export function initializeSidebarGroups(sidebarNav) {
    if (! sidebarNav) {
        return;
    }

    const children = Array.from(sidebarNav.children);
    const groups = [];
    let current = null;

    for (const child of children) {
        if (child.classList.contains('sidebar-label')) {
            current = {
                label: child,
                title: child.textContent?.trim() ?? '',
                links: [],
            };
            groups.push(current);
        } else if (current && child.classList.contains('sidebar-link')) {
            current.links.push(child);
        }
    }

    groups.forEach((group, index) => {
        if (group.links.length === 0) {
            return;
        }

        // Keep Workspace (Dashboard & Help Center) always visible at top.
        if (index === 0 && group.title.toLowerCase() === 'workspace') {
            return;
        }

        const hasActive = group.links.some((link) => link.classList.contains('active'));
        const wrapper = document.createElement('div');
        wrapper.className = 'sidebar-group';
        wrapper.dataset.sidebarGroup = group.title.toLowerCase().replace(/[^a-z0-9]+/g, '-');

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'sidebar-group-toggle';
        toggle.setAttribute('aria-expanded', hasActive ? 'true' : 'false');

        const titleSpan = document.createElement('span');
        titleSpan.className = 'sidebar-group-title';
        titleSpan.textContent = group.title;

        const chevron = document.createElement('span');
        chevron.className = 'sidebar-group-chevron';
        chevron.setAttribute('aria-hidden', 'true');
        chevron.textContent = '›';

        toggle.append(titleSpan, chevron);

        const items = document.createElement('div');
        items.className = 'sidebar-group-items';
        items.hidden = ! hasActive;

        group.label.replaceWith(wrapper);
        group.links.forEach((link) => items.append(link));
        wrapper.append(toggle, items);

        if (hasActive) {
            wrapper.classList.add('is-open');
        }

        toggle.addEventListener('click', () => {
            const isOpen = ! items.hidden;
            items.hidden = isOpen;
            wrapper.classList.toggle('is-open', ! isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        });
    });
}
