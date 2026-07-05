<?php

if (!function_exists('normalize_path')) {
    function normalize_path($path)
    {
        return rtrim(str_replace('\\', '/', $path), '/') . '/';
    }
}

if (!function_exists('join_path')) {
    function join_path($base, $path = '')
    {
        $base = normalize_path($base);
        if ($path === '' || $path === null) {
            return $base;
        }
        return $base . ltrim(str_replace('\\', '/', $path), '/');
    }
}

if (!function_exists('base_path')) {
    function base_path($path = '')
    {
        return join_path(dirname(__DIR__, 2), $path);
    }
}

if (!function_exists('core_path')) {
    function core_path($path = '')
    {
        return base_path('core/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('txtcms_path')) {
    function txtcms_path($path = '')
    {
        return core_path('Txtcms/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('lib_path')) {
    function lib_path($path = '')
    {
        return txtcms_path('Libs/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('function_path')) {
    function function_path($path = '')
    {
        return core_path('Functions/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('config_path')) {
    function config_path($path = '')
    {
        return core_path('Configs/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('template_path')) {
    function template_path($path = '')
    {
        return base_path('template/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('public_path')) {
    function public_path($path = '')
    {
        return base_path('public/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('temp_path')) {
    function temp_path($path = '')
    {
        return base_path('temp/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('storage_path')) {
    function storage_path($path = '')
    {
        return base_path('storage/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('log_path')) {
    function log_path($path = '')
    {
        return storage_path('logs/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('cache_path')) {
    function cache_path($path = '')
    {
        return temp_path('Cache/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('data_path')) {
    function data_path($path = '')
    {
        return temp_path('Data/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('db_path')) {
    function db_path($path = '')
    {
        return temp_path('Db/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('session_path')) {
    function session_path($path = '')
    {
        return storage_path('framework/sessions/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('view_cache_path')) {
    function view_cache_path($path = '')
    {
        return storage_path('framework/views/' . ltrim((string) $path, '/'));
    }
}
