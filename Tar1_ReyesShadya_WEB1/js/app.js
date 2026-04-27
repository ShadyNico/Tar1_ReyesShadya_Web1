/**
 * js/app.js — Punto de entrada de la aplicación
 * ============================================================
 * Se ejecuta cuando el DOM está completamente listo.
 * Inicia el AppController, que construye la nav, carga el
 * primer módulo y establece todos los event listeners.
 * ============================================================
 */

document.addEventListener('DOMContentLoaded', () => {
  AppController.init();
});
