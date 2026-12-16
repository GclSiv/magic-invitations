<script setup lang="ts">
/**
 * Emblema decorativo de la plataforma: un sobre abierto del que asoma
 * una tarjeta de invitación, sellado con lacre dorado.
 *
 * Es puramente ornamental (aria-hidden) y se dibuja con SVG en línea
 * para no depender de imágenes externas ni librerías gráficas.
 */
</script>

<template>
    <div aria-hidden="true" class="group w-full max-w-[17rem] sm:max-w-xs">
        <div class="animate-float">
            <svg viewBox="0 0 240 200" class="h-auto w-full drop-shadow-[0_24px_40px_rgba(0,0,0,0.45)]" focusable="false">
                <!-- Cuerpo trasero y solapa abierta -->
                <rect x="20" y="70" width="200" height="120" rx="10" class="fill-ivory-200" />
                <path d="M20 78 L120 22 L220 78 Z" class="fill-ivory-200 stroke-gold-600/40" stroke-width="1" />

                <!-- Tarjeta que asoma -->
                <g class="transition-transform duration-700 ease-out group-hover:-translate-y-3">
                    <rect x="42" y="34" width="156" height="118" rx="6" class="fill-ivory-50" />
                    <rect
                        x="50"
                        y="42"
                        width="140"
                        height="102"
                        rx="3"
                        fill="none"
                        class="stroke-gold-500"
                        stroke-width="1"
                    />
                    <path
                        d="M120 52 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3 z"
                        class="fill-gold-500 animate-shimmer"
                    />
                    <line x1="86" y1="86" x2="154" y2="86" class="stroke-forest-700/50" stroke-width="3" stroke-linecap="round" />
                    <line x1="96" y1="98" x2="144" y2="98" class="stroke-forest-700/30" stroke-width="2" stroke-linecap="round" />
                    <path d="M92 110 q14 -8 28 0 q14 8 28 0" fill="none" class="stroke-gold-500/80" stroke-width="1.2" />
                </g>

                <!-- Bolsillo frontal -->
                <path d="M20 104 L120 158 L220 104 L220 180 a10 10 0 0 1 -10 10 L30 190 a10 10 0 0 1 -10 -10 Z" class="fill-ivory-100" />
                <path d="M20 104 L120 158 L220 104" fill="none" class="stroke-gold-600/40" stroke-width="1" />

                <!-- Sello de lacre -->
                <g class="transition-transform duration-500 ease-out group-hover:scale-105" style="transform-origin: 120px 158px">
                    <circle cx="120" cy="158" r="17" class="fill-gold-500" />
                    <circle cx="120" cy="158" r="12.5" fill="none" class="stroke-gold-300" stroke-width="1" />
                    <text
                        x="120"
                        y="163.5"
                        text-anchor="middle"
                        class="fill-forest-900 font-display text-[15px] font-semibold italic"
                    >
                        M
                    </text>
                </g>
            </svg>
        </div>
    </div>
</template>
