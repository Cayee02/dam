<?php

return [
    'code' => 'Código :code',
    'support_hint' => 'Si el problema continúa, avisá al personal o a un administrador.',
    'portal' => [
        'hint' => 'Si necesitás ayuda, avisá al personal de la mesa.',
    ],
    '403' => [
        'title' => 'No tenés permiso para esta sección',
        'message' => 'Tu usuario no tiene acceso a esta herramienta. Si la necesitás, pedí autorización a un administrador.',
        'hint' => 'Podés volver al inicio o cerrar sesión para entrar con otro usuario.',
        'icon' => 'shield-lock',
    ],
    '404' => [
        'title' => 'No encontramos esta página',
        'message' => 'Puede que el enlace haya cambiado o que la página ya no exista.',
        'hint' => 'Volvé al inicio para seguir trabajando.',
        'icon' => 'compass',
    ],
    '419' => [
        'title' => 'La sesión se venció',
        'message' => 'Pasó mucho tiempo desde tu última acción o el enlace dejó de ser válido.',
        'hint' => 'Volvé a entrar para continuar. Los datos que guardaste no se perdieron.',
        'icon' => 'clock-history',
    ],
    '429' => [
        'title' => 'Demasiados intentos',
        'message' => 'Hicimos muchas solicitudes seguidas. Esperá unos segundos antes de volver a intentar.',
        'hint' => 'Esto protege tu cuenta y el servicio del restaurante.',
        'icon' => 'hourglass-split',
    ],
    '500' => [
        'title' => 'Tuvimos un problema',
        'message' => 'No pudimos completar la solicitud. El error quedó registrado.',
        'hint' => 'Probá de nuevo; si continúa, avisá a un administrador.',
        'icon' => 'exclamation-triangle',
    ],
    '503' => [
        'title' => 'Estamos en mantenimiento',
        'message' => 'El servicio no está disponible en este momento.',
        'hint' => 'Probá de nuevo en unos minutos.',
        'icon' => 'tools',
    ],
    'portal_404' => [
        'title' => 'Este código QR no está disponible',
        'message' => 'Puede que el código sea incorrecto, esté vencido o que la mesa ya no esté activa.',
        'hint' => 'Pedile al personal que te ayude con la mesa.',
        'icon' => 'qr-code',
    ],
    'actions' => [
        'dashboard' => 'Volver al inicio',
        'login' => 'Iniciar sesión',
        'logout' => 'Cerrar sesión',
        'retry' => 'Reintentar',
    ],
];
