document.addEventListener('DOMContentLoaded', () => {
    const resources = document.querySelector('[data-project-resources]');
    if (!resources) return;

    const tabs = Array.from(resources.querySelectorAll('[data-project-tab]'));
    const panels = Array.from(resources.querySelectorAll('[data-project-panel]'));

    const activateTab = (name) => {
        tabs.forEach((tab) => {
            const active = tab.dataset.projectTab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.projectPanel !== name;
        });
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => activateTab(tab.dataset.projectTab));
    });

    const requestedTab = new URLSearchParams(window.location.search).get('aba');
    if (tabs.some((tab) => tab.dataset.projectTab === requestedTab)) {
        activateTab(requestedTab);
    }

    const dialog = document.querySelector('[data-attachment-dialog]');
    if (!dialog) return;

    const title = dialog.querySelector('[data-attachment-title]');
    const content = dialog.querySelector('[data-attachment-content]');
    const download = dialog.querySelector('[data-attachment-download]');

    document.querySelectorAll('[data-attachment-preview]').forEach((button) => {
        button.addEventListener('click', () => {
            const preview = button.dataset.mime === 'application/pdf'
                ? document.createElement('iframe')
                : document.createElement('img');

            preview.src = button.dataset.url;
            preview.title = button.dataset.name;
            title.textContent = button.dataset.name;
            download.href = button.dataset.download;
            content.replaceChildren(preview);
            dialog.showModal();
        });
    });

    dialog.querySelectorAll('[data-attachment-close]').forEach((button) => {
        button.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => content.replaceChildren());
});
