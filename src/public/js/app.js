// app.js — Misioneros Integrales

document.addEventListener('DOMContentLoaded', () => {

    // ── Menú móvil ──────────────────────────────────────────
    const toggle  = document.getElementById('navbar-toggle');
    const menu    = document.getElementById('navbar-menu');

    if (toggle && menu) {
        toggle.addEventListener('click', () => {
            menu.classList.toggle('abierto');
        });
    }

    // ── Menú del panel admin en móvil ───────────────────────
    const adminToggle  = document.getElementById('admin-menu-toggle');
    const adminSidebar = document.getElementById('admin-sidebar');
    const adminOverlay = document.getElementById('admin-overlay');
    const adminCerrar  = document.getElementById('admin-menu-cerrar');

    if (adminToggle && adminSidebar && adminOverlay) {
        const abrirMenu = (abierto) => {
            adminSidebar.classList.toggle('abierto', abierto);
            adminOverlay.classList.toggle('abierto', abierto);
            document.body.classList.toggle('menu-abierto', abierto);
            adminToggle.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        };

        adminToggle.addEventListener('click', () => {
            abrirMenu(!adminSidebar.classList.contains('abierto'));
        });
        adminOverlay.addEventListener('click', () => abrirMenu(false));
        if (adminCerrar) adminCerrar.addEventListener('click', () => abrirMenu(false));
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') abrirMenu(false);
        });
    }

    // ── Bs ÷ tasa → USD en los formularios de finanzas ──────
    // El servidor hace la misma cuenta; esto es para que se vea antes de guardar.
    document.querySelectorAll('form').forEach(form => {
        const usd  = form.querySelector('input[type="number"][name="monto_usd"]');
        const ves  = form.querySelector('input[type="number"][name="monto_ves"]');
        const tasa = form.querySelector('input[type="number"][name="tasa_cambio"]');
        if (!usd || !ves || !tasa) return;

        const recalcular = () => {
            const bs = parseFloat(ves.value), t = parseFloat(tasa.value);
            if (bs > 0 && t > 0) usd.value = (bs / t).toFixed(2);
        };
        ves.addEventListener('input', recalcular);
        tasa.addEventListener('input', recalcular);
    });

    // Una cuenta con dueño decide quién recibió la plata; el servidor lo
    // aplica igual, esto es para que el formulario no muestre otra cosa.
    document.querySelectorAll('form').forEach(form => {
        const cuenta  = form.querySelector('select[name="cuenta_id"]');
        const destino = form.querySelector('select[name="destino_recepcion"]');
        if (!cuenta || !destino) return;
        cuenta.addEventListener('change', () => {
            const dueno = cuenta.selectedOptions[0]?.dataset.pertenece;
            if (dueno) destino.value = dueno;
        });
    });

    // ── Cerrar alertas ──────────────────────────────────────
    document.querySelectorAll('.alerta [data-cerrar]').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.closest('.alerta').remove();
        });
    });

    // ── Auto-cerrar alertas de éxito ────────────────────────
    const alertaExito = document.querySelector('.alerta--exito');
    if (alertaExito) {
        setTimeout(() => {
            alertaExito.style.opacity = '0';
            alertaExito.style.transition = 'opacity 0.5s';
            setTimeout(() => alertaExito.remove(), 500);
        }, 4000);
    }

});
