import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import PetDevelopmentPage from '../../resources/js/Pages/PetDevelopment/Index.vue';
import PetDevelopmentForm from '../../resources/js/Modules/Progress/PetDevelopmentForm.vue';
import PetShowPage from '../../resources/js/Pages/Pets/Show.vue';

vi.mock('@inertiajs/vue3', () => ({
    Link: {
        props: ['href'],
        template: '<a :href="href"><slot /></a>',
    },
    useForm: () => ({
        processing: false,
        delete: vi.fn(),
    }),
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
    return mount(PetDevelopmentPage, {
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

function responseForCollection(path, data = [], next = null, meta = null) {
    const payload = {
        data,
        links: { next },
    };

    if (meta) {
        payload.meta = meta;
    }

    return jsonResponse(payload);
}

beforeEach(() => {
    vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
        const path = new URL(url, window.location.origin).pathname;

        return Promise.resolve(path.endsWith('/weight-records')
            ? responseForCollection(path)
            : responseForCollection(path));
    }));
    document.cookie = 'XSRF-TOKEN=csrf-token; path=/';
});

afterEach(() => {
    vi.unstubAllGlobals();
    document.cookie = 'XSRF-TOKEN=; Max-Age=0; path=/';
});

describe('Pet Development page', () => {
    it('loads independent histories and weight data and renders the shared chart', async () => {
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const path = new URL(url, window.location.origin).pathname;

            if (path.endsWith('/weight-records')) {
                return Promise.resolve(responseForCollection(path, [
                    { id: 8, weight: '8.25', measured_at: '2020-03-10' },
                ]));
            }

            if (path.endsWith('/milestones')) {
                return Promise.resolve(responseForCollection(path, [], null, { total: 27 }));
            }

            return Promise.resolve(responseForCollection(path));
        }));
        const wrapper = mountPage();

        await flushPromises();

        expect(fetch).toHaveBeenCalledTimes(3);
        expect(fetch.mock.calls.map(([url]) => new URL(url, window.location.origin).pathname)).toEqual(expect.arrayContaining([
            '/api/pets/1/milestones',
            '/api/pets/1/development-records',
            '/api/pets/1/weight-records',
        ]));
        expect(wrapper.get('[aria-label="Gráfico de evolução do peso de Luna"]').findAll('circle')).toHaveLength(1);
        expect(wrapper.text()).toContain('Nenhum marco registrado');
        expect(wrapper.text()).toContain('Marcos (27)');

        await buttonWithText(wrapper, 'Evolução (0)').trigger('click');
        expect(wrapper.text()).toContain('Nenhuma evolução registrada');

        wrapper.unmount();
    });

    it.each([
        [401, 'Sua sessão expirou. Entre novamente para continuar.'],
        [403, 'Este pet está arquivado e permite apenas consultar os registros.'],
        [404, 'Este registro não foi encontrado.'],
        [500, 'O servidor respondeu com erro (HTTP 500). Tente novamente.'],
    ])('shows a specific message for HTTP %s responses', async (status, message) => {
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const path = new URL(url, window.location.origin).pathname;

            return Promise.resolve(path.endsWith('/milestones')
                ? jsonResponse({ message: 'HTTP failure' }, status)
                : responseForCollection(path));
        }));

        const wrapper = mountPage();
        await flushPromises();

        expect(wrapper.text()).toContain(message);
        expect(wrapper.text()).not.toContain('Não foi possível conectar ao servidor');

        wrapper.unmount();
    });

    it('shows an HTTP error instead of a connection error for non-JSON server errors', async () => {
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const path = new URL(url, window.location.origin).pathname;

            return Promise.resolve(path.endsWith('/milestones')
                ? {
                    ok: false,
                    status: 500,
                    json: vi.fn().mockRejectedValue(new SyntaxError()),
                }
                : responseForCollection(path));
        }));

        const wrapper = mountPage();
        await flushPromises();

        expect(wrapper.text()).toContain('O servidor respondeu com erro (HTTP 500).');
        expect(wrapper.text()).not.toContain('Não foi possível conectar ao servidor');

        wrapper.unmount();
    });

    it('shows an invalid-response error for incompatible JSON envelopes', async () => {
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const path = new URL(url, window.location.origin).pathname;

            return Promise.resolve(path.endsWith('/milestones')
                ? jsonResponse({ data: 'not-a-collection' })
                : responseForCollection(path));
        }));

        const wrapper = mountPage();
        await flushPromises();

        expect(wrapper.text()).toContain('O servidor retornou uma resposta inválida.');
        expect(wrapper.text()).not.toContain('Não foi possível conectar ao servidor');

        wrapper.unmount();
    });

    it('shows a connection error when the request cannot reach the server', async () => {
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const path = new URL(url, window.location.origin).pathname;

            if (path.endsWith('/milestones')) {
                return Promise.reject(new TypeError('Failed to fetch'));
            }

            return Promise.resolve(responseForCollection(path));
        }));

        const wrapper = mountPage();
        await flushPromises();

        expect(wrapper.text()).toContain('Não foi possível conectar ao servidor.');

        wrapper.unmount();
    });

    it('hides the empty weight chart after a failed request and retries successfully', async () => {
        let weightAttempts = 0;
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const path = new URL(url, window.location.origin).pathname;

            if (path.endsWith('/weight-records')) {
                weightAttempts += 1;

                if (weightAttempts === 1) {
                    return Promise.resolve(jsonResponse({ message: 'Unavailable' }, 500));
                }

                return Promise.resolve(responseForCollection(path, [
                    { id: 8, weight: '8.25', measured_at: '2020-03-10' },
                ]));
            }

            return Promise.resolve(responseForCollection(path));
        }));

        const wrapper = mountPage();
        await flushPromises();

        expect(wrapper.text()).toContain('O servidor respondeu com erro (HTTP 500).');
        expect(wrapper.text()).not.toContain('Ainda não há medições de peso para exibir.');

        await buttonWithText(wrapper, 'Tentar novamente').trigger('click');
        await flushPromises();

        expect(weightAttempts).toBe(2);
        expect(wrapper.find('[role="alert"]').exists()).toBe(false);
        expect(wrapper.get('[aria-label="Gráfico de evolução do peso de Luna"]').findAll('circle')).toHaveLength(1);

        wrapper.unmount();
    });

    it('creates, edits, and deletes milestones and development records through their APIs', async () => {
        const records = {
            milestones: [],
            'development-records': [],
        };
        let nextId = 1;
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url, options = {}) => {
            const path = new URL(url, window.location.origin).pathname;
            const method = options.method ?? 'GET';
            const pathSegments = path.split('/');
            const resource = ['PUT', 'DELETE'].includes(method)
                ? pathSegments.at(-2)
                : pathSegments.at(-1);

            if (resource === 'weight-records') {
                return Promise.resolve(responseForCollection(resource));
            }

            if (method === 'POST') {
                const record = {
                    ...JSON.parse(options.body),
                    id: nextId++,
                    pet_id: 1,
                };
                records[resource] = [record, ...records[resource]];

                return Promise.resolve(jsonResponse({ data: record }, 201));
            }

            if (method === 'PUT') {
                const id = Number(path.split('/').at(-1));
                const updated = {
                    ...records[resource].find((record) => record.id === id),
                    ...JSON.parse(options.body),
                };
                records[resource] = records[resource].map((record) => record.id === id ? updated : record);

                return Promise.resolve(jsonResponse({ data: updated }));
            }

            if (method === 'DELETE') {
                const id = Number(path.split('/').at(-1));
                records[resource] = records[resource].filter((record) => record.id !== id);

                return Promise.resolve({ ok: true, status: 204 });
            }

            return Promise.resolve(responseForCollection(resource, records[resource]));
        }));

        const wrapper = mountPage();
        await flushPromises();

        await buttonWithText(wrapper, 'Adicionar marco').trigger('click');
        await wrapper.get('#development-milestone-title').setValue('Primeiro passeio');
        await wrapper.get('#development-milestone-occurred_at').setValue('2020-03-10');
        await wrapper.get('#development-milestone-description').setValue('Explorou o parque.');
        await wrapper.get('form').trigger('submit');
        await flushPromises();

        expect(wrapper.text()).toContain('Primeiro passeio');
        const milestonePost = fetch.mock.calls.find(([, options]) => options?.method === 'POST');
        expect(new URL(milestonePost[0], window.location.origin).pathname).toBe('/api/pets/1/milestones');
        expect(JSON.parse(milestonePost[1].body)).toMatchObject({
            title: 'Primeiro passeio',
            occurred_at: '2020-03-10',
        });
        expect(milestonePost[1].headers['X-XSRF-TOKEN']).toBe('csrf-token');

        await buttonWithText(wrapper, 'Editar').trigger('click');
        await wrapper.get('#development-milestone-title').setValue('Primeira viagem');
        await wrapper.get('form').trigger('submit');
        await flushPromises();
        expect(wrapper.text()).toContain('Primeira viagem');

        const confirm = vi.spyOn(window, 'confirm').mockReturnValue(true);
        await buttonWithText(wrapper, 'Excluir').trigger('click');
        await flushPromises();
        expect(confirm).toHaveBeenCalledOnce();
        expect(fetch.mock.calls.some(([, options]) => options?.method === 'DELETE')).toBe(true);
        expect(wrapper.text()).toContain('Nenhum marco registrado');

        await buttonWithText(wrapper, 'Evolução (0)').trigger('click');
        await buttonWithText(wrapper, 'Adicionar evolução').trigger('click');
        await wrapper.get('#development-development-description').setValue('Começou a brincar com outros cães.');
        await wrapper.get('#development-development-observed_at').setValue('2020-03-11');
        await wrapper.get('form').trigger('submit');
        await flushPromises();

        expect(wrapper.text()).toContain('Registro de evolução');
        const developmentPost = fetch.mock.calls
            .filter(([, options]) => options?.method === 'POST')
            .at(-1);
        expect(new URL(developmentPost[0], window.location.origin).pathname).toBe('/api/pets/1/development-records');
        expect(JSON.parse(developmentPost[1].body)).toMatchObject({
            title: '',
            description: 'Começou a brincar com outros cães.',
            observed_at: '2020-03-11',
        });

        await buttonWithText(wrapper, 'Editar').trigger('click');
        await wrapper.get('#development-development-title').setValue('Interação social');
        await wrapper.get('form').trigger('submit');
        await flushPromises();
        expect(wrapper.text()).toContain('Interação social');

        await buttonWithText(wrapper, 'Excluir').trigger('click');
        await flushPromises();
        expect(wrapper.text()).toContain('Nenhuma evolução registrada');

        wrapper.unmount();
    });

    it('shows API validation errors beside the matching form fields', async () => {
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url, options = {}) => {
            if (options.method === 'POST') {
                return Promise.resolve(jsonResponse({
                    message: 'The title field is required.',
                    errors: { title: ['Informe o título do marco.'] },
                }, 422));
            }

            return Promise.resolve(responseForCollection(new URL(url, window.location.origin).pathname));
        }));

        const wrapper = mountPage();
        await flushPromises();
        await buttonWithText(wrapper, 'Adicionar marco').trigger('click');
        await wrapper.get('form').trigger('submit');
        await flushPromises();

        expect(wrapper.text()).toContain('Informe o título do marco.');
        expect(wrapper.text()).toContain('Confira os campos destacados');

        wrapper.unmount();
    });

    it('loads the next page only for the active history', async () => {
        const milestonePageOne = Array.from({ length: 15 }, (_, index) => ({
            id: index + 1,
            title: `Marco ${index + 1}`,
            occurred_at: '2020-03-10',
            description: null,
        }));
        const nextUrl = 'http://localhost/api/pets/1/milestones?page=2';
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const pathname = new URL(url, window.location.origin).pathname;

            if (String(url).includes('page=2')) {
                return Promise.resolve(responseForCollection(pathname, [{
                    id: 16,
                    title: 'Marco 16',
                    occurred_at: '2020-03-09',
                    description: null,
                }]));
            }

            if (pathname.endsWith('/milestones')) {
                return Promise.resolve(responseForCollection(pathname, milestonePageOne, nextUrl));
            }

            return Promise.resolve(responseForCollection(pathname));
        }));

        const wrapper = mountPage();
        await flushPromises();
        expect(wrapper.text()).toContain('Marco 1');
        expect(buttonWithText(wrapper, 'Carregar mais registros')).toBeDefined();

        await buttonWithText(wrapper, 'Evolução (0)').trigger('click');
        expect(buttonWithText(wrapper, 'Carregar mais registros')).toBeUndefined();
        await buttonWithText(wrapper, 'Marcos (15)').trigger('click');
        await buttonWithText(wrapper, 'Carregar mais registros').trigger('click');
        await flushPromises();

        expect(fetch.mock.calls.some(([url]) => String(url).includes('page=2'))).toBe(true);
        expect(wrapper.text()).toContain('Marco 16');

        wrapper.unmount();
    });

    it('loads the next page of development records and uses the API total in the category count', async () => {
        const firstPage = Array.from({ length: 15 }, (_, index) => ({
            id: index + 1,
            title: `Evolução ${index + 1}`,
            description: 'Registro de acompanhamento.',
            observed_at: '2020-03-10',
        }));
        const nextUrl = 'http://localhost/api/pets/1/development-records?page=2';
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const pathname = new URL(url, window.location.origin).pathname;

            if (String(url).includes('page=2')) {
                return Promise.resolve(responseForCollection(pathname, [{
                    id: 16,
                    title: 'Evolução 16',
                    description: 'Novo registro.',
                    observed_at: '2020-03-09',
                }], null, { total: 16 }));
            }

            if (pathname.endsWith('/development-records')) {
                return Promise.resolve(responseForCollection(pathname, firstPage, nextUrl, { total: 16 }));
            }

            return Promise.resolve(responseForCollection(pathname));
        }));

        const wrapper = mountPage();
        await flushPromises();

        expect(wrapper.text()).toContain('Evolução (16)');
        await buttonWithText(wrapper, 'Evolução (16)').trigger('click');
        expect(wrapper.text()).toContain('Evolução 1');
        expect(buttonWithText(wrapper, 'Carregar mais registros')).toBeDefined();

        await buttonWithText(wrapper, 'Carregar mais registros').trigger('click');
        await flushPromises();

        expect(fetch.mock.calls.some(([url]) => String(url).includes('page=2'))).toBe(true);
        expect(wrapper.text()).toContain('Evolução 16');
        expect(wrapper.text()).toContain('Evolução (16)');

        wrapper.unmount();
    });

    it('retries a failed development-record page with its cursor and preserves earlier records', async () => {
        const firstPage = Array.from({ length: 15 }, (_, index) => ({
            id: index + 1,
            title: `Evolução ${index + 1}`,
            description: 'Registro de acompanhamento.',
            observed_at: '2020-03-10',
        }));
        const nextUrl = 'http://localhost/api/pets/1/development-records?page=2';
        let pageTwoAttempts = 0;
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const pathname = new URL(url, window.location.origin).pathname;

            if (String(url).includes('page=2')) {
                pageTwoAttempts += 1;

                return Promise.resolve(pageTwoAttempts === 1
                    ? jsonResponse({ message: 'Unavailable' }, 500)
                    : responseForCollection(pathname, [{
                        id: 16,
                        title: 'Evolução 16',
                        description: 'Novo registro.',
                        observed_at: '2020-03-09',
                    }], null, { total: 16 }));
            }

            if (pathname.endsWith('/development-records')) {
                return Promise.resolve(responseForCollection(pathname, firstPage, nextUrl, { total: 16 }));
            }

            return Promise.resolve(responseForCollection(pathname));
        }));

        const wrapper = mountPage();
        await flushPromises();
        await buttonWithText(wrapper, 'Evolução (16)').trigger('click');
        await buttonWithText(wrapper, 'Carregar mais registros').trigger('click');
        await flushPromises();

        expect(wrapper.findAll('article')).toHaveLength(15);
        expect(wrapper.text()).toContain('Evolução 1');
        expect(wrapper.text()).not.toContain('Evolução 16');

        await buttonWithText(wrapper, 'Tentar novamente').trigger('click');
        await flushPromises();

        expect(pageTwoAttempts).toBe(2);
        expect(fetch.mock.calls.filter(([url]) => String(url).includes('page=2'))).toHaveLength(2);
        expect(wrapper.findAll('article')).toHaveLength(16);
        expect(wrapper.text()).toContain('Evolução 1');
        expect(wrapper.text()).toContain('Evolução 16');

        wrapper.unmount();
    });

    it('retries a failed weight page with its cursor and preserves earlier measurements', async () => {
        const firstPage = Array.from({ length: 15 }, (_, index) => ({
            id: index + 1,
            weight: `${8 + index / 10}`,
            measured_at: `2020-03-${String(25 - index).padStart(2, '0')}`,
        }));
        const nextUrl = 'http://localhost/api/pets/1/weight-records?page=2';
        let pageTwoAttempts = 0;
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const pathname = new URL(url, window.location.origin).pathname;

            if (String(url).includes('page=2')) {
                pageTwoAttempts += 1;

                return Promise.resolve(pageTwoAttempts === 1
                    ? jsonResponse({ message: 'Unavailable' }, 500)
                    : responseForCollection(pathname, [{
                        id: 16,
                        weight: '9.5',
                        measured_at: '2020-03-09',
                    }]));
            }

            if (pathname.endsWith('/weight-records')) {
                return Promise.resolve(responseForCollection(pathname, firstPage, nextUrl));
            }

            return Promise.resolve(responseForCollection(pathname));
        }));

        const wrapper = mountPage();
        await flushPromises();
        expect(wrapper.get('[aria-label="Gráfico de evolução do peso de Luna"]').findAll('circle')).toHaveLength(15);

        await buttonWithText(wrapper, 'Carregar mais medições de peso').trigger('click');
        await flushPromises();
        expect(wrapper.get('[aria-label="Gráfico de evolução do peso de Luna"]').findAll('circle')).toHaveLength(15);

        await buttonWithText(wrapper, 'Tentar novamente').trigger('click');
        await flushPromises();

        expect(pageTwoAttempts).toBe(2);
        expect(fetch.mock.calls.filter(([url]) => String(url).includes('page=2'))).toHaveLength(2);
        expect(wrapper.get('[aria-label="Gráfico de evolução do peso de Luna"]').findAll('circle')).toHaveLength(16);

        wrapper.unmount();
    });

    it('does not send a delete request when deletion is cancelled', async () => {
        const milestone = {
            id: 1,
            title: 'Primeiro passeio',
            occurred_at: '2020-03-10',
            description: null,
        };
        vi.stubGlobal('fetch', vi.fn().mockImplementation((url) => {
            const path = new URL(url, window.location.origin).pathname;

            return Promise.resolve(path.endsWith('/milestones')
                ? responseForCollection(path, [milestone])
                : responseForCollection(path));
        }));
        const confirm = vi.spyOn(window, 'confirm').mockReturnValue(false);

        const wrapper = mountPage();
        await flushPromises();
        await buttonWithText(wrapper, 'Excluir').trigger('click');
        await flushPromises();

        expect(confirm).toHaveBeenCalledOnce();
        expect(fetch.mock.calls.some(([, options]) => options?.method === 'DELETE')).toBe(false);
        expect(wrapper.text()).toContain('Primeiro passeio');

        confirm.mockRestore();
        wrapper.unmount();
    });

    it('shows read-only histories for archived pets', async () => {
        const wrapper = mountPage({ id: 4, name: 'Rex', archived: true });

        await flushPromises();

        expect(wrapper.text()).toContain('somente para consulta');
        expect(wrapper.get('a[href="/pets/4"]').text()).toContain('Voltar para Rex');
        expect(wrapper.findAll('button').some((button) => button.text().includes('Adicionar'))).toBe(false);
        expect(wrapper.findAll('button').some((button) => button.text() === 'Editar')).toBe(false);
        expect(wrapper.findAll('button').some((button) => button.text() === 'Excluir')).toBe(false);
        expect(fetch).toHaveBeenCalledTimes(3);

        wrapper.unmount();
    });
});

describe('PetDevelopmentForm', () => {
    it('renders resource-specific required fields and emits entered data', async () => {
        const milestoneForm = mount(PetDevelopmentForm, {
            props: { kind: 'milestone' },
        });

        expect(milestoneForm.get('#development-milestone-title').attributes('required')).toBeDefined();
        expect(milestoneForm.get('#development-milestone-occurred_at').attributes('required')).toBeDefined();
        expect(milestoneForm.get('#development-milestone-description').attributes('required')).toBeUndefined();

        await milestoneForm.get('#development-milestone-title').setValue('Primeiro passeio');
        await milestoneForm.get('#development-milestone-occurred_at').setValue('2020-03-10');
        await milestoneForm.get('form').trigger('submit');
        expect(milestoneForm.emitted('submit')[0][0]).toMatchObject({
            title: 'Primeiro passeio',
            occurred_at: '2020-03-10',
            description: '',
        });
        milestoneForm.unmount();

        const developmentForm = mount(PetDevelopmentForm, {
            props: {
                kind: 'development',
                record: {
                    title: null,
                    description: 'Interage com os brinquedos.',
                    observed_at: '2020-03-11',
                },
                errors: { description: ['Informe uma descrição.'] },
            },
        });

        expect(developmentForm.get('#development-development-title').attributes('required')).toBeUndefined();
        expect(developmentForm.get('#development-development-description').attributes('required')).toBeDefined();
        expect(developmentForm.text()).toContain('Informe uma descrição.');

        await developmentForm.get('#development-development-description').setValue('Mais ativo.');
        await developmentForm.get('form').trigger('submit');
        expect(developmentForm.emitted('submit')[0][0]).toMatchObject({
            description: 'Mais ativo.',
            observed_at: '2020-03-11',
        });
    });
});

describe('Pet Show page', () => {
    it('links to the pet development page', () => {
        const wrapper = mount(PetShowPage, {
            props: {
                pet: {
                    id: 12,
                    name: 'Luna',
                    species_label: 'Gato',
                    birth_date: null,
                    sex_label: null,
                    weight: null,
                    notes: null,
                    photo_url: null,
                },
            },
            global: {
                stubs: {
                    PetLayout: { template: '<main><slot /></main>' },
                },
            },
        });

        expect(wrapper.find('a[href="/pets/12/development"]').text()).toBe('Desenvolvimento');
    });

    it('keeps archived pet details readable without showing write actions', () => {
        const wrapper = mount(PetShowPage, {
            props: {
                pet: {
                    id: 12,
                    name: 'Luna',
                    species_label: 'Gato',
                    birth_date: null,
                    sex_label: null,
                    weight: null,
                    notes: null,
                    photo_url: null,
                    deleted_at: '2026-12-01T10:00:00.000000Z',
                },
            },
            global: {
                stubs: {
                    PetLayout: { template: '<main><slot /></main>' },
                },
            },
        });

        expect(wrapper.text()).toContain('somente para consulta');
        expect(wrapper.find('a[href="/pets/12/health-records"]').exists()).toBe(true);
        expect(wrapper.find('a[href="/pets/12/development"]').exists()).toBe(true);
        expect(wrapper.find('a[href="/pets/12/edit"]').exists()).toBe(false);
        expect(wrapper.findAll('button').some((button) => button.text().includes('Arquivar'))).toBe(false);
    });
});
