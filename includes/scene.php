<svg id="scene" viewBox="0 0 720 560" role="img" aria-labelledby="scene-title scene-desc" preserveAspectRatio="xMidYMid slice">
  <title id="scene-title">Illustration of the VPS campus through the school day</title>
  <desc id="scene-desc">A school building with a clock tower, a playground, children and a school bus. The sun and sky change as the slider moves from 7:30 am to 2:00 pm.</desc>
  <defs>
    <linearGradient id="skyG" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" style="stop-color:var(--sky-top)"/><stop offset="1" style="stop-color:var(--sky-bot)"/>
    </linearGradient>
    <radialGradient id="sunG"><stop offset="0" stop-color="#fff6c8"/><stop offset=".55" stop-color="#ffd24a"/><stop offset="1" stop-color="#ffc233"/></radialGradient>
    <radialGradient id="glowG"><stop offset="0" stop-color="#fff2a8" stop-opacity=".75"/><stop offset="1" stop-color="#fff2a8" stop-opacity="0"/></radialGradient>
    <clipPath id="frame"><rect width="720" height="560"/></clipPath>
  </defs>
  <g clip-path="url(#frame)">
    <rect width="720" height="560" fill="url(#skyG)"/>

    <g id="sun"><circle r="120" fill="url(#glowG)"/><circle r="36" fill="url(#sunG)"/></g>

    <g class="cloud c1" fill="#fff" opacity=".92"><ellipse cx="120" cy="120" rx="52" ry="17"/><ellipse cx="150" cy="106" rx="34" ry="19"/><ellipse cx="96" cy="110" rx="28" ry="15"/></g>
    <g class="cloud c2" fill="#fff" opacity=".85"><ellipse cx="520" cy="80" rx="46" ry="14"/><ellipse cx="545" cy="68" rx="28" ry="16"/><ellipse cx="500" cy="72" rx="24" ry="12"/></g>
    <g class="cloud c3" fill="#fff" opacity=".7"><ellipse cx="340" cy="170" rx="40" ry="12"/><ellipse cx="362" cy="160" rx="24" ry="13"/></g>

    <g class="birds" fill="none" stroke="#2a3a73" stroke-width="2" stroke-linecap="round" opacity=".6">
      <path class="b1" d="M0 0q6-7 12 0q6-7 12 0"/><path class="b2" d="M0 0q5-6 10 0q5-6 10 0"/>
    </g>

    <path d="M0 400 Q120 340 250 385 T520 370 T720 392 V560 H0Z" fill="#8fd9b6"/>
    <path d="M0 430 Q150 385 300 420 T600 410 T720 425 V560 H0Z" fill="#5fc79a"/>

    <!-- school building -->
    <g id="school">
      <rect x="150" y="300" width="420" height="150" rx="6" fill="#fff7e6"/>
      <rect x="150" y="300" width="420" height="14" fill="#2f4bff"/>
      <rect x="130" y="296" width="460" height="10" rx="5" fill="#1f33c4"/>
      <!-- tower -->
      <rect x="310" y="196" width="100" height="108" fill="#fff7e6"/>
      <path d="M298 200 L360 150 L422 200Z" fill="#2f4bff"/>
      <circle cx="360" cy="236" r="26" fill="#fff" stroke="#101b3d" stroke-width="4"/>
      <g id="hands" stroke="#101b3d" stroke-linecap="round">
        <line id="hh" x1="360" y1="236" x2="360" y2="222" stroke-width="4"/>
        <line id="mh" x1="360" y1="236" x2="360" y2="215" stroke-width="2.5"/>
      </g>
      <circle cx="360" cy="236" r="3" fill="#ff5d73"/>
      <!-- sign -->
      <rect x="236" y="320" width="248" height="34" rx="17" fill="#101b3d"/>
      <text x="360" y="343" text-anchor="middle" font-family="Bricolage Grotesque, system-ui, sans-serif" font-weight="700" font-size="18" fill="#ffc233" letter-spacing="1">VPS Global School</text>
      <!-- windows -->
      <g fill="#bfe0ff" stroke="#2f4bff" stroke-width="3">
        <rect x="176" y="372" width="42" height="46" rx="6"/><rect x="236" y="372" width="42" height="46" rx="6"/>
        <rect x="442" y="372" width="42" height="46" rx="6"/><rect x="502" y="372" width="42" height="46" rx="6"/>
      </g>
      <g stroke="#2f4bff" stroke-width="2"><path d="M197 372v46M257 372v46M463 372v46M523 372v46M176 395h42M236 395h42M442 395h42M502 395h42"/></g>
      <!-- door -->
      <path d="M326 450 V404 a34 34 0 0 1 68 0 V450Z" fill="#ff5d73"/>
      <path d="M360 372 V450" stroke="#fff7e6" stroke-width="3"/>
      <circle cx="350" cy="418" r="2.6" fill="#fff7e6"/><circle cx="370" cy="418" r="2.6" fill="#fff7e6"/>
    </g>

    <!-- flag -->
    <g id="flag">
      <rect x="601" y="262" width="4" height="190" fill="#4a5a8f"/>
      <g class="wave"><rect x="605" y="264" width="52" height="11" fill="#ff9933"/><rect x="605" y="275" width="52" height="11" fill="#fff"/><rect x="605" y="286" width="52" height="11" fill="#138808"/>
      <circle cx="631" cy="280.5" r="4" fill="none" stroke="#000a8c" stroke-width="1.2"/></g>
    </g>

    <!-- ground -->
    <rect x="0" y="448" width="720" height="112" fill="#4fbd8b"/>
    <path d="M300 450 H420 L470 560 H250Z" fill="#f2dcb0"/>
    <path d="M0 500 H720" stroke="#42a97a" stroke-width="3" stroke-dasharray="2 14" stroke-linecap="round"/>

    <!-- trees -->
    <g><rect x="76" y="388" width="10" height="64" fill="#8a5a36"/><circle cx="81" cy="378" r="38" fill="#2fa56f"/><circle cx="60" cy="394" r="24" fill="#3bb87e"/><circle cx="102" cy="396" r="22" fill="#3bb87e"/></g>
    <g><rect x="640" y="404" width="9" height="50" fill="#8a5a36"/><circle cx="644" cy="394" r="30" fill="#2fa56f"/><circle cx="662" cy="406" r="18" fill="#3bb87e"/></g>

    <!-- children -->
    <g id="kids">
      <g class="kid k1" transform="translate(196 452)"><circle cy="-34" r="9" fill="#f1c9a0"/><path d="M-9-24h18l3 26h-24z" fill="#ff5d73"/><rect x="-7" y="2" width="5" height="16" rx="2" fill="#1f33c4"/><rect x="2" y="2" width="5" height="16" rx="2" fill="#1f33c4"/><path d="M-9-37q9-10 18 0z" fill="#101b3d"/></g>
      <g class="kid k2" transform="translate(236 462)"><circle cy="-34" r="9" fill="#e0b088"/><path d="M-9-24h18l3 26h-24z" fill="#ffc233"/><rect x="-7" y="2" width="5" height="16" rx="2" fill="#2f4bff"/><rect x="2" y="2" width="5" height="16" rx="2" fill="#2f4bff"/><path d="M-9-37q9-11 18 0z" fill="#3a2a1f"/></g>
      <g class="kid k3" transform="translate(500 456)"><circle cy="-34" r="9" fill="#f1c9a0"/><path d="M-9-24h18l3 26h-24z" fill="#19b28a"/><rect x="-7" y="2" width="5" height="16" rx="2" fill="#101b3d"/><rect x="2" y="2" width="5" height="16" rx="2" fill="#101b3d"/><path d="M-10-36q10-12 20 0l1 6h-22z" fill="#2a1d14"/></g>
      <g class="kid k4" transform="translate(542 466)"><circle cy="-34" r="9" fill="#d9a97c"/><path d="M-9-24h18l3 26h-24z" fill="#2f4bff"/><rect x="-7" y="2" width="5" height="16" rx="2" fill="#ffc233"/><rect x="2" y="2" width="5" height="16" rx="2" fill="#ffc233"/><path d="M-9-37q9-10 18 0z" fill="#101b3d"/></g>
      <g class="kid k5" transform="translate(300 488)"><circle cy="-34" r="9" fill="#e0b088"/><path d="M-9-24h18l3 26h-24z" fill="#ffc233"/><rect x="-7" y="2" width="5" height="16" rx="2" fill="#ff5d73"/><rect x="2" y="2" width="5" height="16" rx="2" fill="#ff5d73"/><path d="M-10-36q10-12 20 0l1 6h-22z" fill="#3a2a1f"/></g>
    </g>

    <!-- bus -->
    <g id="bus" transform="translate(-260 538)">
      <rect x="0" y="-52" width="190" height="52" rx="14" fill="#ffc233"/>
      <rect x="0" y="-22" width="190" height="6" fill="#101b3d" opacity=".8"/>
      <g fill="#cfe8ff" stroke="#101b3d" stroke-width="2"><rect x="14" y="-44" width="30" height="18" rx="4"/><rect x="52" y="-44" width="30" height="18" rx="4"/><rect x="90" y="-44" width="30" height="18" rx="4"/><rect x="128" y="-44" width="30" height="18" rx="4"/></g>
      <rect x="164" y="-44" width="20" height="30" rx="4" fill="#cfe8ff" stroke="#101b3d" stroke-width="2"/>
      <text x="14" y="-6" font-family="Bricolage Grotesque, system-ui, sans-serif" font-weight="700" font-size="10" fill="#101b3d">VPS GLOBAL SCHOOL</text>
      <g fill="#101b3d"><circle cx="40" cy="2" r="12"/><circle cx="150" cy="2" r="12"/></g><g fill="#e9eefc"><circle cx="40" cy="2" r="5"/><circle cx="150" cy="2" r="5"/></g>
    </g>
  </g>
</svg>
