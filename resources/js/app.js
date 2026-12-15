/**
 * Paquete del sitio publico.
 *
 * Aqui SI se arranca Alpine, porque el sitio publico no usa Livewire. El panel
 * usa resources/js/admin.js, que no lo arranca a proposito: Livewire trae su
 * propio Alpine y dos instancias lo dejan sin registrar componentes.
 */

import Alpine from 'alpinejs'
import gallery from './gallery'
import propertySearch from './property-search'
import { initWhatsappTracking } from './whatsapp-tracking'
import { initPropertyFilters } from './property-filters'

Alpine.data('gallery', gallery)
Alpine.data('propertySearch', propertySearch)

window.Alpine = Alpine
Alpine.start()

initWhatsappTracking()
initPropertyFilters()

/**
 * Capa de efectos (GSAP + Lenis).
 *
 * Las animaciones respetan la preferencia de movimiento del dispositivo.
 *
 * Ver docs/13_MOTION_AND_EFFECTS.md seccion 2.
 */
import('./motion.js').then(({ initMotion }) => initMotion())
import('./compare.js').then(({ initCompareFlight }) => initCompareFlight())
