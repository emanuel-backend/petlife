import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import HealthRecordsPage from '../../resources/js/Pages/HealthRecords/Index.vue';
import HealthRecordForm from '../../resources/js/Modules/Progress/HealthRecordForm.vue';

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<span />' },
    Link: {
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
    router: { post: vi.fn() },
    usePage: () => ({ props: {} }),
}));

const emptyCollection = {
    data: [],
    links: { next: null },
};

function jsonResponse(payload, status = 200) {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: vi.fn().mockResolvedValue(payload),
    };
}

function mountPage(pet = { id: 1, name: 'Luna', archived: false }) {
    return mount(HealthRecordsPage, {
        props: { pet },
        global: {
            stubs: {
                PetLayout: { template: '<main><slot /></main>' },
            },
        },
    });
}

function buttonWithText(wrapper, text) {
    return wrapper.findAll('button').find((button) => button.text() === text);
}

beforeEach(() => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(jsonResponse(emptyCollection)));
    document.cookie = 'XSRF-TOKEN=csrf-token; path=/';
});

afterEach(() => {
    vi.unstubAllGlobals();
    document.cookie = 'XSRF-TOKEN=; Max-Age=0; path=/';
});

describe('HealthRecords page', () => {
    it('loads each category from its JSON endpoint and presents the empty state', async () => {
        const resolveRequests = [];
        vi.stubGlobal('fetch', vi.fn(() => new Promise((resolve) => resolveRequests.push(resolve))));
        const wrapper = mountPage();

        await nextTick();
        expect(wrapper.text()).toContain('Carregando histórico...');
        resolveRequests.forEach((resolve) => resolve(jsonResponse(emptyCollection)));
        await flushPromises();

        expect(fetch).toHaveBeenCalledTimes(5);
        for (const path of [
            'weight-records',
            'vaccination-records',
            'veterinary-visits',
            'medication-records',
            'health-observations',
        ]) {
            expect(fetch.mock.calls.some(([url]) => String(url).includes(`/api/pets/1/${path}`))).toBe(true);
        }
        expect(wrapper.text()).toContain('Nenhum registro nesta categoria');

        wrapper.unmount();
    });

    it('filters the combined history by category', async () => {
        const weight = {
            id: 10,
            pet_id: 1,
            weight: '8.25',
            measured_at: '2026-11-20',
            notes: 'Rotina',
        };
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => (
            String(url).includes('/weight-records')
                ? Promise.resolve(jsonResponse({ data: [weight], links: { next: null } }))
                : Promise.resolve(jsonResponse(emptyCollection))
        )));

        const wrapper = mountPage();
        await flushPromises();

        expect(wrapper.text()).toContain('Peso: 8,25 kg');
        expect(wrapper.get('[aria-label="Gráfico de evolução do peso de Luna"]').findAll('circle')).toHaveLength(1);

        const tabs = wrapper.findAll('nav[aria-label="Categorias do histórico"] button');
        await tabs.find((tab) => tab.text().includes('Vacinas')).trigger('click');
        expect(wrapper.text()).not.toContain('Peso: 8,25 kg');
        expect(wrapper.text()).toContain('Nenhum registro nesta categoria');

        await tabs.find((tab) => tab.text().startsWith('Peso')).trigger('click');
        expect(wrapper.text()).toContain('Peso: 8,25 kg');

        wrapper.unmount();
    });

    it('creates, edits, and confirms deletion through the JSON API', async () => {
        let weightRecords = [];
        const createdRecord = {
            id: 15,
            pet_id: 1,
            weight: '11.20',
            measured_at: '2026-11-20',
            notes: null,
        };
        const updatedRecord = { ...createdRecord, weight: '12.30' };

        vi.stubGlobal('fetch', vi.fn().mockImplementation((url, options = {}) => {
            const method = options.method ?? 'GET';

            if (method === 'POST') {
                weightRecords = [createdRecord];
                return Promise.resolve(jsonResponse({ data: createdRecord }, 201));
            }

            if (method === 'PUT') {
                weightRecords = [updatedRecord];
                return Promise.resolve(jsonResponse({ data: updatedRecord }));
            }

            if (method === 'DELETE') {
                weightRecords = [];
                return Promise.resolve({ ok: true, status: 204 });
            }

            return Promise.resolve(jsonResponse({
                data: String(url).includes('/weight-records') ? weightRecords : [],
                links: { next: null },
            }));
        }));

        const wrapper = mountPage();
        await flushPromises();
        await buttonWithText(wrapper, 'Novo registro').trigger('click');
        await wrapper.get('#health-record-weight').setValue('11.20');
        await wrapper.get('#health-record-measured_at').setValue('2026-11-20');
        await wrapper.get('form').trigger('submit');
        await flushPromises();

        const postCall = fetch.mock.calls.find(([, options]) => options?.method === 'POST');
        expect(postCall).toBeDefined();
        expect(Number(JSON.parse(postCall[1].body).weight)).toBeCloseTo(11.2);
        expect(postCall[1].headers['X-XSRF-TOKEN']).toBe('csrf-token');
        expect(wrapper.text()).toContain('Peso: 11,20 kg');

        await buttonWithText(wrapper, 'Editar').trigger('click');
        await wrapper.get('#health-record-weight').setValue('12.30');
        await wrapper.get('form').trigger('submit');
        await flushPromises();

        const putCall = fetch.mock.calls.find(([, options]) => options?.method === 'PUT');
        expect(putCall).toBeDefined();
        expect(Number(JSON.parse(putCall[1].body).weight)).toBeCloseTo(12.3);
        expect(wrapper.text()).toContain('Peso: 12,30 kg');

        const confirm = vi.spyOn(window, 'confirm').mockReturnValue(false);
        await buttonWithText(wrapper, 'Excluir').trigger('click');
        expect(confirm).toHaveBeenCalledOnce();
        expect(fetch.mock.calls.some(([, options]) => options?.method === 'DELETE')).toBe(false);

        confirm.mockReturnValue(true);
        await buttonWithText(wrapper, 'Excluir').trigger('click');
        await flushPromises();
        expect(fetch.mock.calls.some(([, options]) => options?.method === 'DELETE')).toBe(true);
        expect(wrapper.text()).toContain('Nenhum registro nesta categoria');

        wrapper.unmount();
    });

    it('shows a read-only state for archived pets', async () => {
        const wrapper = mountPage({ id: 4, name: 'Rex', archived: true });
        await flushPromises();

        expect(wrapper.text()).toContain('somente para consulta');
        expect(wrapper.findAll('button').some((button) => button.text().includes('Novo registro'))).toBe(false);
        expect(wrapper.findAll('button').some((button) => button.text() === 'Editar')).toBe(false);
        expect(wrapper.findAll('button').some((button) => button.text() === 'Excluir')).toBe(false);

        wrapper.unmount();
    });

    it('shows a retryable error when the history API is unavailable', async () => {
        vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Network unavailable')));

        const wrapper = mountPage();
        await flushPromises();

        expect(wrapper.text()).toContain('Não foi possível conectar ao servidor');
        expect(wrapper.text()).toContain('Tentar novamente');

        wrapper.unmount();
    });

    it('shows validation errors returned by the API beside their fields', async () => {
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url, options = {}) => (
            options.method === 'POST'
                ? Promise.resolve(jsonResponse({
                    message: 'The weight field is invalid.',
                    errors: { weight: ['O peso precisa ser maior que zero.'] },
                }, 422))
                : Promise.resolve(jsonResponse(emptyCollection))
        )));

        const wrapper = mountPage();
        await flushPromises();
        await buttonWithText(wrapper, 'Novo registro').trigger('click');
        await wrapper.get('#health-record-weight').setValue('0');
        await wrapper.get('#health-record-measured_at').setValue('2026-11-20');
        await wrapper.get('form').trigger('submit');
        await flushPromises();

        expect(wrapper.text()).toContain('O peso precisa ser maior que zero.');
        expect(wrapper.text()).toContain('Confira os campos destacados');

        wrapper.unmount();
    });
});

describe('HealthRecordForm', () => {
    it('renders API validation errors and emits the edited vaccination payload', async () => {
        const wrapper = mount(HealthRecordForm, {
            props: {
                category: 'vaccination',
                record: {
                    vaccine_name: 'Antirrábica',
                    applied_at: '2026-10-10',
                    next_due_at: null,
                    professional: null,
                    notes: null,
                },
                errors: { vaccine_name: ['Informe o nome da vacina.'] },
            },
        });

        expect(wrapper.text()).toContain('Informe o nome da vacina.');
        expect(wrapper.get('#health-record-vaccine_name').element.value).toBe('Antirrábica');

        await wrapper.get('#health-record-vaccine_name').setValue('V8');
        await wrapper.get('form').trigger('submit');

        expect(wrapper.emitted('submit')[0][0]).toMatchObject({
            vaccine_name: 'V8',
            applied_at: '2026-10-10',
        });
    });
});
