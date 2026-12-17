import {
    Armchair,
    BookHeart,
    BookImage,
    CalendarDays,
    CircleCheck,
    Clapperboard,
    Images,
    LayoutDashboard,
    LayoutTemplate,
    PenLine,
    QrCode,
    ScanLine,
    Settings,
    UserCog,
    Users,
} from '@lucide/vue';
import type { AdminNavigationGroup, AdminNavigationItem } from '@/types/admin';

/**
 * Única fuente de la navegación administrativa.
 *
 * La barra lateral de escritorio, el riel contraído y el menú móvil se
 * construyen a partir de esta lista. Solo los módulos con una página
 * Inertia real llevan `href`: los endpoints JSON de EVENT-01 nunca se
 * enlazan desde aquí.
 */
export const adminNavigationGroups: readonly AdminNavigationGroup[] = [
    { id: 'principal', label: 'Principal' },
    { id: 'diseno', label: 'Diseño' },
    { id: 'invitados', label: 'Invitados' },
    { id: 'celebracion', label: 'Celebración' },
    { id: 'experiencias', label: 'Experiencias' },
    { id: 'administracion', label: 'Administración' },
];

const eventManagement = ['manage-own-events'] as const;

export const adminNavigationItems: readonly AdminNavigationItem[] = [
    {
        id: 'dashboard',
        label: 'Dashboard',
        icon: LayoutDashboard,
        group: 'principal',
        abilities: ['access-admin'],
        availability: 'available',
        href: '/admin',
    },
    { id: 'events', label: 'Mis eventos', icon: CalendarDays, group: 'principal', abilities: eventManagement, availability: 'upcoming' },

    { id: 'visual-editor', label: 'Editor visual', icon: PenLine, group: 'diseno', abilities: eventManagement, availability: 'upcoming' },
    { id: 'templates', label: 'Plantillas', icon: LayoutTemplate, group: 'diseno', abilities: eventManagement, availability: 'upcoming' },
    { id: 'media', label: 'Multimedia', icon: Images, group: 'diseno', abilities: eventManagement, availability: 'upcoming' },

    { id: 'guests', label: 'Familias e invitados', icon: Users, group: 'invitados', abilities: eventManagement, availability: 'upcoming' },
    { id: 'rsvp', label: 'Confirmaciones', icon: CircleCheck, group: 'invitados', abilities: eventManagement, availability: 'upcoming' },
    { id: 'seating', label: 'Distribución de mesas', icon: Armchair, group: 'invitados', abilities: eventManagement, availability: 'upcoming' },

    { id: 'passes', label: 'Pases digitales QR', icon: QrCode, group: 'celebracion', abilities: eventManagement, availability: 'upcoming' },
    {
        id: 'access-control',
        label: 'Control de acceso',
        icon: ScanLine,
        group: 'celebracion',
        abilities: ['manage-own-events', 'validate-event-passes'],
        availability: 'upcoming',
    },

    { id: 'wishes', label: 'Libro de deseos', icon: BookHeart, group: 'experiencias', abilities: eventManagement, availability: 'upcoming' },
    { id: 'album', label: 'Álbum digital', icon: BookImage, group: 'experiencias', abilities: eventManagement, availability: 'upcoming' },
    { id: 'stories', label: 'Historias interactivas', icon: Clapperboard, group: 'experiencias', abilities: eventManagement, availability: 'upcoming' },

    { id: 'users', label: 'Usuarios', icon: UserCog, group: 'administracion', abilities: ['manage-platform'], availability: 'upcoming' },
    { id: 'settings', label: 'Configuración', icon: Settings, group: 'administracion', abilities: ['manage-platform'], availability: 'upcoming' },
];
