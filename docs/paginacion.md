# Componente de paginación

El componente Blade `x-pagination` usa el estilo Tabler y recibe un paginador de Laravel generado con `paginate()`. No depende de modelos, controladores ni rutas de un módulo concreto y no requiere JavaScript.

En el controlador:

```php
$registros = MiModelo::query()
    ->orderByDesc('id')
    ->paginate(6, ['*'], 'registros_page')
    ->withQueryString();
```

En la vista, después del listado:

```blade
<x-pagination :paginator="$registros" label="Paginación del listado" />
```

Opciones:

- `paginator`: obligatorio, resultado de `paginate()`; requiere conteo total. No usar `simplePaginate()` ni `cursorPaginate()`.
- `label`: nombre accesible de la navegación.
- `show-summary`: muestra el rango y el total; es `true` por defecto. Para ocultarlo: `:show-summary="false"`.
- Atributos HTML adicionales, como `class` e `id`, se aplican al contenedor.

Si hay varios listados en la misma página, usa nombres distintos para el tercer argumento de `paginate()`. `withQueryString()` conserva filtros y las páginas de otros listados. Opcionalmente agrega `->fragment('id-del-listado')` para que la navegación regrese al listado.

Con cero registros no se muestra el componente. Con una sola página se muestra únicamente el resumen. En móvil se muestran Anterior, página actual / total de páginas y Siguiente; en escritorio también aparecen los números de página.

La vista interna `components/pagination-links.blade.php` define los controles. Los cambios de diseño se realizan allí y se comparten entre los módulos que usen el componente.
