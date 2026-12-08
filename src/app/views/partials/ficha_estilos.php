<?php
/**
 * Estilos de las fichas imprimibles (postulantes y coordinadores):
 * las dos son el mismo documento, así que el formato vive aquí.
 */
?>
<style>
    :root {
        --verde: #167a5e;
        --verde-dark: #0f5a45;
        --verde-light: #e8f5f0;
        --dorado: #cea237;
        --azul: #003d6b;
        --gris: #555;
        --linea: #e3e3e3;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        font-family: 'Segoe UI', Montserrat, Arial, sans-serif;
        color: #222;
        background: #f0f2f1;
        line-height: 1.5;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* Barra de acciones (no se imprime) */
    .toolbar {
        position: sticky; top: 0; z-index: 10;
        background: var(--verde-dark);
        padding: .75rem 1.25rem;
        display: flex; gap: .6rem; justify-content: center;
    }
    .toolbar button, .toolbar a {
        font: inherit; font-size: .9rem; font-weight: 600;
        border: 0; border-radius: 6px; cursor: pointer;
        padding: .55rem 1.2rem; text-decoration: none;
        display: inline-flex; align-items: center; gap: .45rem;
    }
    .toolbar .btn-print { background: var(--dorado); color: #2b2200; }
    .toolbar .btn-back  { background: rgba(255,255,255,.15); color: #fff; }

    /* Hoja A4 */
    .hoja {
        background: #fff;
        max-width: 820px;
        margin: 1.5rem auto;
        box-shadow: 0 6px 24px rgba(0,0,0,.12);
        overflow: hidden;
    }

    /* Encabezado */
    .ficha-head {
        background: var(--verde);
        color: #fff;
        padding: 1.5rem 2rem;
        display: flex; align-items: center; gap: 1rem;
    }
    .ficha-head__logo { height: 56px; }
    .ficha-head__txt h1 { font-size: 1.15rem; letter-spacing: .5px; }
    .ficha-head__txt p { font-size: .8rem; opacity: .9; }
    .ficha-head__num {
        margin-left: auto; text-align: right;
        font-size: .78rem; opacity: .92;
    }

    /* Bloque identidad */
    .identidad {
        display: flex; gap: 1.5rem;
        padding: 1.75rem 2rem 1.25rem;
        border-bottom: 3px solid var(--verde-light);
    }
    .foto {
        width: 130px; height: 165px; flex: 0 0 130px;
        border-radius: 8px; object-fit: cover;
        border: 3px solid var(--verde-light);
        background: var(--verde-light);
    }
    .foto--vacia {
        display: flex; align-items: center; justify-content: center;
        color: var(--verde); font-size: 2.5rem;
    }
    .identidad__datos h2 {
        font-size: 1.55rem; color: var(--azul); line-height: 1.2;
    }
    .identidad__sub { color: var(--dorado); font-weight: 600; font-size: .92rem; margin-bottom: .6rem; }
    .chips { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .5rem; }
    .chip {
        background: var(--verde-light); color: var(--verde-dark);
        font-size: .76rem; font-weight: 600;
        padding: .25rem .65rem; border-radius: 20px;
    }
    .badge-estatus {
        display: inline-block; margin-top: .65rem;
        font-size: .78rem; font-weight: 700; color: #fff;
        background: var(--verde-dark); padding: .3rem .8rem; border-radius: 6px;
    }

    /* Resumen */
    .seccion { padding: 1.25rem 2rem; border-bottom: 1px solid var(--linea); }
    .seccion__titulo {
        font-size: .82rem; text-transform: uppercase; letter-spacing: 1px;
        color: var(--verde); font-weight: 700; margin-bottom: .7rem;
        display: flex; align-items: center; gap: .5rem;
    }
    .seccion__titulo::before {
        content: ''; width: 4px; height: 16px; background: var(--dorado); border-radius: 2px;
    }
    .resumen { font-size: .95rem; color: #333; text-align: justify; }

    /* Grid de datos */
    .datos-grid {
        display: grid; grid-template-columns: 1fr 1fr; gap: .65rem 2rem;
    }
    .dato { font-size: .88rem; }
    .dato__label { color: var(--gris); font-size: .74rem; text-transform: uppercase; letter-spacing: .5px; }
    .dato__val { font-weight: 600; color: #222; }

    /* Proceso */
    .proceso { display: grid; grid-template-columns: repeat(5, 1fr); gap: .5rem; }
    .etapa { text-align: center; font-size: .72rem; }
    .etapa__punto {
        width: 26px; height: 26px; border-radius: 50%; margin: 0 auto .35rem;
        display: flex; align-items: center; justify-content: center;
        background: var(--linea); color: #fff; font-weight: 700; font-size: .8rem;
    }
    .etapa--aprobado  .etapa__punto { background: var(--verde); }
    .etapa--en_proceso .etapa__punto { background: var(--dorado); }
    .etapa--rechazado .etapa__punto { background: #b53c3c; }
    .etapa__estado { color: var(--gris); }

    /* Pie */
    .ficha-pie {
        background: var(--verde-dark); color: #fff;
        padding: 1rem 2rem; font-size: .76rem;
        display: flex; justify-content: space-between; align-items: center; gap: 1rem;
    }
    .ficha-pie a { color: #fff; }

    /* Cada ficha es una sola hoja: tamaño carta, márgenes cortos y
       el contenido apretado lo justo para que no se pase a una segunda. */
    @page { size: letter; margin: 10mm; }
    @media print {
        body { background: #fff; font-size: 12px; }
        .toolbar { display: none; }
        .hoja { box-shadow: none; margin: 0; max-width: 100%; page-break-inside: avoid; }
        .hoja + .hoja { page-break-before: always; }
        .seccion, .identidad { page-break-inside: avoid; }
        .ficha-head { padding: 1rem 1.5rem; }
        .identidad { padding: 1.1rem 1.5rem .9rem; }
        .seccion { padding: .8rem 1.5rem; }
        .ficha-pie { padding: .7rem 1.5rem; }
    }
    @media (max-width: 640px) {
        .datos-grid { grid-template-columns: 1fr; }
        .identidad { flex-direction: column; align-items: center; text-align: center; }
        .proceso { grid-template-columns: repeat(2, 1fr); }
    }
</style>
