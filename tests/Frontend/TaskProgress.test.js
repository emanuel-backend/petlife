import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import TaskProgressPage from '../../resources/js/Pages/TaskProgress/Index.vue';
import PetLayout from '../../resources/js/Layouts/PetLayout.vue';

vi.mock('@inertiajs/vue3', () => ({
    Head: { template: '<span />' },
    Link: {
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
    router: { post: vi.fn() },
    usePage: () => ({ props: {} }),
}));

function jsonResponse(payload, status = 200) {
    return {
        ok: status >= 200 && status < 300,
        status,
        json: vi.fn().mockResolvedValue(payload),
    };
}

function progressResponse(overrides = {}) {
    return {
        filters: {
            from: '2026-12-01',
            to: '2026-12-04',
            pet_id: null,
        },
        timezone: 'America/Sao_Paulo',
        metrics: {
            completed: 1,
            pending: 2,
            overdue: 1,
            canceled: 1,
            completion_rate: 1 / 3,
        },
        history: {
            data: [{
                id: 8,
                title: 'Dar banho',
                pet_name: 'Rex',
                pet_archived: false,
                scheduled_date: '2026-12-03',
                scheduled_time: null,
                status: 'completed',
                is_overdue: false,
                event_at: '2026-12-04T12:00:00.000000Z',
                series_frequency: 'weekly',
                occurrence_number: 2,
            }],
            links: { next: null },
        },
        ...overrides,
    };
}

function mountPage() {
    return mount(TaskProgressPage, {
        props: {
            pets: [
                { id: 1, name: 'Rex', archived: false },
                { id: 2, name: 'Luna', archived: true },
            ],
            filters: {
                from: '2026-12-01',
                to: '2026-12-04',
                pet_id: '',
            },
            timezone: 'America/Sao_Paulo',
        },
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
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(jsonResponse(progressResponse())));
});

afterEach(() => {
    vi.unstubAllGlobals();
});

describe('TaskProgress page', () => {
    it('adds a responsive Progresso link to the authenticated navigation', () => {
        const wrapper = mount(PetLayout, {
            props: { title: 'Progresso' },
        });

        expect(wrapper.findAll('a').some((link) => link.text() === 'Progresso')).toBe(true);
        expect(wrapper.find('nav').classes()).toContain('flex-wrap');

        wrapper.unmount();
    });

    it('loads progress, renders the indicators, rate, chronological item and archived pet option', async () => {
        const wrapper = mountPage();

        await flushPromises();

        expect(fetch).toHaveBeenCalledOnce();
        expect(String(fetch.mock.calls[0][0])).toContain('/api/task-progress?from=2026-12-01&to=2026-12-04');
        expect(fetch.mock.calls[0][1]).toMatchObject({
            method: 'GET',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });
        expect(wrapper.text()).toContain('Concluídas');
        expect(wrapper.text()).toContain('Pendentes');
        expect(wrapper.text()).toContain('Atrasadas');
        expect(wrapper.text()).toContain('Canceladas');
        expect(wrapper.text()).toContain('33,3%');
        expect(wrapper.text()).toContain('Dar banho');
        expect(wrapper.text()).toContain('Concluída em');
        expect(wrapper.get('#progress-pet').text()).toContain('Luna (arquivado)');

        wrapper.unmount();
    });

    it('applies date and pet filters to the API request', async () => {
        const wrapper = mountPage();
        await flushPromises();

        await wrapper.get('#progress-from').setValue('2026-11-01');
        await wrapper.get('#progress-to').setValue('2026-11-30');
        await wrapper.get('#progress-pet').setValue('2');
        await wrapper.get('form').trigger('submit');
        await flushPromises();

        expect(fetch).toHaveBeenCalledTimes(2);
        expect(String(fetch.mock.calls[1][0])).toContain('from=2026-11-01');
        expect(String(fetch.mock.calls[1][0])).toContain('to=2026-11-30');
        expect(String(fetch.mock.calls[1][0])).toContain('pet_id=2');

        wrapper.unmount();
    });

    it('loads subsequent history pages and appends their entries', async () => {
        vi.stubGlobal('fetch', vi.fn()
            .mockResolvedValueOnce(jsonResponse(progressResponse({
                history: {
                    data: [progressResponse().history.data[0]],
                    links: { next: 'http://localhost/api/task-progress?page=2&from=2026-12-01&to=2026-12-04' },
                },
            })))
            .mockResolvedValueOnce(jsonResponse(progressResponse({
                history: {
                    data: [{ ...progressResponse().history.data[0], id: 9, title: 'Passear' }],
                    links: { next: null },
                },
            }))));

        const wrapper = mountPage();
        await flushPromises();
        await buttonWithText(wrapper, 'Carregar mais tarefas').trigger('click');
        await flushPromises();

        expect(fetch).toHaveBeenCalledTimes(2);
        expect(String(fetch.mock.calls[1][0])).toContain('page=2');
        expect(wrapper.text()).toContain('Dar banho');
        expect(wrapper.text()).toContain('Passear');

        wrapper.unmount();
    });

    it('shows an empty state and resets filters to the initial period', async () => {
        vi.stubGlobal('fetch', vi.fn().mockResolvedValue(jsonResponse(progressResponse({
            history: { data: [], links: { next: null } },
        }))));

        const wrapper = mountPage();
        await flushPromises();
        expect(wrapper.text()).toContain('Nenhuma tarefa neste período');

        await wrapper.get('#progress-pet').setValue('2');
        await buttonWithText(wrapper, 'Limpar').trigger('click');
        await flushPromises();

        expect(wrapper.get('#progress-from').element.value).toBe('2026-12-01');
        expect(wrapper.get('#progress-to').element.value).toBe('2026-12-04');
        expect(wrapper.get('#progress-pet').element.value).toBe('');

        wrapper.unmount();
    });

    it('shows loading and a retryable error when the API is unavailable', async () => {
        const resolvers = [];
        vi.stubGlobal('fetch', vi.fn()
            .mockImplementationOnce(() => new Promise((resolve) => resolvers.push(resolve)))
            .mockRejectedValueOnce(new TypeError('Network unavailable'))
            .mockResolvedValueOnce(jsonResponse(progressResponse())));

        const wrapper = mountPage();
        await nextTick();
        expect(wrapper.text()).toContain('Carregando progresso...');
        resolvers[0](jsonResponse(progressResponse()));
        await flushPromises();

        await wrapper.get('form').trigger('submit');
        await flushPromises();
        expect(wrapper.text()).toContain('Não foi possível conectar ao servidor');

        await buttonWithText(wrapper, 'Tentar novamente').trigger('click');
        await flushPromises();
        expect(wrapper.text()).not.toContain('Não foi possível conectar ao servidor');
        expect(wrapper.text()).toContain('Dar banho');

        wrapper.unmount();
    });
});
