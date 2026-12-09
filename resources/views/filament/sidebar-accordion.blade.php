{{--
    Sidebar groups behave as an accordion: opening one closes the others, and
    on each page load only the group holding the current page stays open.
    Works on Filament's own sidebar store, so collapse state is still saved.
--}}
<script>
    document.addEventListener('alpine:initialized', () => {
        const store = window.Alpine?.store('sidebar');

        if (! store) {
            return;
        }

        const groups = () => Array.from(document.querySelectorAll('.fi-sidebar-nav .fi-sidebar-group.fi-collapsible[data-group-label]'))
            .map((group) => group.dataset.groupLabel)
            .filter(Boolean);

        const openOnly = (label) => {
            store.collapsedGroups = groups().filter((group) => group !== label);
        };

        store.toggleCollapsedGroup = function (group) {
            const collapsed = this.collapsedGroups ?? [];

            if (collapsed.includes(group)) {
                openOnly(group);
            } else {
                this.collapsedGroups = collapsed.concat(group);
            }
        };

        // A nested item (Updates under Site Settings) does not mark its group active.
        const active = document.querySelector('.fi-sidebar-nav .fi-sidebar-group.fi-collapsible.fi-active[data-group-label]')
            ?? document.querySelector('.fi-sidebar-nav .fi-sidebar-item.fi-active')?.closest('.fi-sidebar-group.fi-collapsible[data-group-label]');
        const firstOpen = groups().find((group) => ! (store.collapsedGroups ?? []).includes(group));

        openOnly(active?.dataset.groupLabel ?? firstOpen ?? null);
    });
</script>
{{--
    Collapsible sections side by side (Site Settings tabs, for example) act
    as an accordion too: opening one closes its open siblings. Sections inside
    a [data-cp-accordion] element count as siblings wherever they are nested.
--}}
<script>
    document.addEventListener('click', (event) => {
        const header = event.target.closest('.fi-section.fi-collapsible > .fi-section-header');

        const onToggle = event.target.closest('.fi-section-collapse-btn') || ! event.target.closest('.fi-section-header-after-ctn');

        if (! header || ! onToggle || ! window.Alpine) {
            return;
        }

        const section = header.parentElement;

        // Filament toggles the section in its own click handler; act after it.
        setTimeout(() => {
            if (window.Alpine.$data(section).isCollapsed) {
                return;
            }

            // A [data-cp-accordion] wrapper (the Updates tab) groups every collapsible
            // section inside it, however each one is rendered.
            const group = section.closest('[data-cp-accordion]');
            const container = section.closest('.fi-sc');
            const siblings = group
                ? group.querySelectorAll('.fi-section.fi-collapsible')
                : container?.querySelectorAll(':scope > * > .fi-sc-component > .fi-sc-section > .fi-section.fi-collapsible, :scope > * > .fi-sc-component > .fi-section.fi-collapsible');

            siblings?.forEach((sibling) => {
                if (sibling !== section) {
                    window.Alpine.$data(sibling).isCollapsed = true;
                }
            });
        });
    }, true);
</script>
