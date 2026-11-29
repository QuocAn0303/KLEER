<?php defined('ABSPATH') || exit; ?>
<div class="kleer-emblem" aria-hidden="true">
    <svg class="kleer-emblem__art" viewBox="0 0 240 240" fill="none" focusable="false">
        <defs>
            <clipPath id="kleer-leaf-silhouette"><path d="M201 24C111 7 43 39 28 104c-11 50 13 93 60 102 67 13 115-56 113-182Z"/></clipPath>
            <pattern id="kleer-leaf-stripes" width="16" height="16" patternUnits="userSpaceOnUse" patternTransform="rotate(-38)">
                <g class="kleer-emblem__pattern-lines"><path d="M-16 0v16M0 0v16M16 0v16" stroke="#fff" stroke-opacity=".58" stroke-width="5"/></g>
            </pattern>
            <pattern id="kleer-leaf-dots" width="19" height="19" patternUnits="userSpaceOnUse">
                <circle cx="7" cy="7" r="3" fill="#fff" fill-opacity=".62"/>
            </pattern>
            <pattern id="kleer-leaf-petals" width="28" height="28" patternUnits="userSpaceOnUse">
                <path d="M14 4c-8 0-10 10 0 10C14 4 24 6 24 14c0 8-10 10-10 0 0 10-10 8-10 0" stroke="#fff" stroke-opacity=".5" stroke-width="1.5"/>
            </pattern>
            <pattern id="kleer-leaf-grid" width="22" height="22" patternUnits="userSpaceOnUse" patternTransform="rotate(12)">
                <path d="M0 0h22v22" stroke="#fff" stroke-opacity=".45" stroke-width="2"/>
            </pattern>
        </defs>
        <g class="kleer-emblem__leaf">
            <g clip-path="url(#kleer-leaf-silhouette)">
                <path class="kleer-emblem__tile kleer-emblem__tile--1" d="M16 12h100v104H16z"/>
                <path class="kleer-emblem__tile kleer-emblem__tile--2" d="M116 12h100v104H116z"/>
                <path class="kleer-emblem__tile kleer-emblem__tile--3" d="M16 116h100v104H16z"/>
                <path class="kleer-emblem__tile kleer-emblem__tile--4" d="M116 116h100v104H116z"/>
                <path d="M16 12h100v104H16z" fill="url(#kleer-leaf-stripes)"/>
                <path d="M116 12h100v104H116z" fill="url(#kleer-leaf-dots)"/>
                <path d="M16 116h100v104H16z" fill="url(#kleer-leaf-petals)"/>
                <path d="M116 116h100v104H116z" fill="url(#kleer-leaf-grid)"/>
                <path d="M116 12v208M16 116h200" stroke="#f7faf4" stroke-width="3"/>
                <path d="M45 187 183 48m-67 68-2-38m2 38 38-2" stroke="#f7faf4" stroke-width="4" stroke-linecap="round"/>
            </g>
            <path class="kleer-emblem__stem" d="M27 220c18-26 38-48 58-68" stroke="#315e40" stroke-width="5" stroke-linecap="round"/>
            <path class="kleer-emblem__small-leaf" d="M181 9c4-13 17-16 27-13-1 16-15 22-27 13Z" transform="translate(0 10)" fill="#487e56"/>
        </g>
        <g class="kleer-emblem__sparkle kleer-emblem__sparkle--1" stroke="#749e73" stroke-width="1.8" stroke-linecap="round"><path d="M221 67v12m-6-6h12"/></g>
        <g class="kleer-emblem__sparkle kleer-emblem__sparkle--2" stroke="#749e73" stroke-width="1.8" stroke-linecap="round"><path d="M18 56v8m-4-4h8"/></g>
        <circle class="kleer-emblem__sparkle kleer-emblem__sparkle--3" cx="197" cy="199" r="3" fill="#749e73"/>
    </svg>
</div>
