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

        const active = document.querySelector('.fi-sidebar-nav .fi-sidebar-group.fi-collapsible.fi-active[data-group-label]');
        const firstOpen = groups().find((group) => ! (store.collapsedGroups ?? []).includes(group));

        openOnly(active?.dataset.groupLabel ?? firstOpen ?? null);
    });
</script>
