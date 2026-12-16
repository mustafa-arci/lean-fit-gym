const menu = document.querySelector('[data-menu]');
menu?.addEventListener('click', () => {
    const open = document.querySelector('#side').classList.toggle('open');
    menu.setAttribute('aria-expanded', String(open));
});
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());

const roleForm = document.querySelector('[data-role-form]');
if (roleForm) {
    const role = roleForm.querySelector('[data-role]');
    const member = roleForm.querySelector('[data-member-field]');
    const refreshRole = () => {
        member.hidden = role.value !== 'member';
        member.querySelector('select').required = role.value === 'member';
        roleForm.querySelectorAll('[data-scope]').forEach(section => {
            section.hidden = section.dataset.scope !== role.value;
            section.querySelectorAll('input').forEach(input => { input.disabled = section.hidden; });
        });
    };
    role.addEventListener('change', refreshRole);
    refreshRole();
}
