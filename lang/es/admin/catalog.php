<?php

return [

    'property_types' => 'Tipos de propiedad',
    'amenities' => 'Amenidades',
    'locations' => 'Ubicaciones',

    'created' => 'Elemento creado.',
    'updated' => 'Cambios guardados.',
    'deleted' => 'Elemento eliminado.',
    'in_use' => 'No se puede eliminar: lo usan :count propiedades. Desactívalo si no quieres que aparezca.',
    'has_children' => 'No se puede eliminar: contiene :count elementos. Elimínalos o muévelos primero.',

    'new' => 'Añadir',
    'edit' => 'Editar',
    'save' => 'Guardar',
    'cancel' => 'Cancelar',
    'delete' => 'Eliminar',
    'confirm_delete' => '¿Eliminar este elemento?',

    'fields' => [
        'name' => 'Nombre',
        'slug' => 'Parte final del enlace',
        'slug_help' => 'Se genera del nombre si lo dejas vacío. Aparece en las URL de los filtros.',
        'icon' => 'Icono',
        'icon_help' => 'Nombre de un icono de Material Symbols, por ejemplo: pool, villa, security.',
        'category' => 'Categoría',
        'category_help' => 'Agrupa las amenidades en el formulario: building, services, interior, location.',
        'is_active' => 'Activo',
        'order' => 'Orden',
        'usage' => 'Propiedades',
    ],

    'status' => [
        'active' => 'Activo',
        'inactive' => 'Oculto',
    ],

    'empty' => 'Todavía no hay elementos.',
    'inactive_help' => 'Los elementos ocultos no aparecen en el sitio público ni en los filtros, pero se conservan en las propiedades que ya los usan.',

    'locations_intro' => 'Provincias, ciudades y sectores de República Dominicana. Los nombres de lugar no se traducen.',
    'add_city' => 'Añadir ciudad',
    'add_sector' => 'Añadir sector',
    'add_province' => 'Añadir provincia',
    'province' => 'Provincia',
    'city' => 'Ciudad',
    'sector' => 'Sector',
    'cities_count' => ':count ciudades',
    'sectors_count' => ':count sectores',
    'name_placeholder' => 'Nombre',

];
