(() => {
    const context = document.modelContext ?? navigator.modelContext;
    const endpoint = document.querySelector('meta[name="agent:endpoint"]')?.content;
    if (typeof context?.registerTool !== 'function' || !endpoint) {
        return;
    }

    const url = new URL(endpoint, document.baseURI);
    if (url.origin !== window.location.origin) {
        return;
    }

    const registration = new AbortController();
    window.addEventListener('pagehide', (event) => {
        if (!event.persisted) {
            registration.abort();
        }
    });

    const tool = {
        name: 'search_storefront',
        description: 'Find public products and pages on the storefront by keyword.',
        inputSchema: {
            type: 'object',
            properties: {
                query: {
                    type: 'string',
                    description: 'Product name or other search keywords.',
                    minLength: 1,
                    maxLength: 120
                }
            },
            required: ['query'],
            additionalProperties: false
        },
        annotations: {readOnlyHint: true},
        async execute({query}) {
            if (typeof query !== 'string' || !query.trim() || [...query].length > 120) {
                throw new Error('Provide a text query of 1–120 characters.');
            }

            const requestUrl = new URL(url);
            requestUrl.searchParams.set('q', query);
            const response = await fetch(requestUrl, {
                credentials: 'omit',
                redirect: 'error',
                headers: {Accept: 'text/markdown'}
            });
            if (!response.ok || !response.headers.get('content-type')?.startsWith('text/markdown')) {
                throw new Error('Public storefront search is unavailable.');
            }

            return {content: [{type: 'text', text: await response.text()}]};
        }
    };

    Promise.resolve()
        .then(() => context.registerTool(tool, {signal: registration.signal}))
        .catch((error) => console.warn('Could not register public storefront search', error));
})();
