<svg id="scene" viewBox="0 0 720 560" role="img" aria-labelledby="scene-title scene-desc" preserveAspectRatio="xMidYMid slice">
  <title id="scene-title">Illustration of the VPS campus through the school day</title>
  <desc id="scene-desc">The school's two-storey building with its columned entrance and flag, the playground, children and a school bus. The sun and sky change as the slider moves from 7:30 am to 2:00 pm.</desc>
  <defs>
    <linearGradient id="skyG" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0" style="stop-color:var(--sky-top)"/><stop offset="1" style="stop-color:var(--sky-bot)"/>
    </linearGradient>
    <radialGradient id="sunG"><stop offset="0" stop-color="#fff6c8"/><stop offset=".55" stop-color="#ffd24a"/><stop offset="1" stop-color="#ffc233"/></radialGradient>
    <radialGradient id="glowG"><stop offset="0" stop-color="#fff2a8" stop-opacity=".75"/><stop offset="1" stop-color="#fff2a8" stop-opacity="0"/></radialGradient>
    <linearGradient id="glassG" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#7cc4cc"/><stop offset="1" stop-color="#3d7f93"/></linearGradient>
    <linearGradient id="doorG" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#3b6270"/><stop offset="1" stop-color="#14232b"/></linearGradient>
    <linearGradient id="woodG" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#7a4a2c"/><stop offset=".5" stop-color="#b0704a"/><stop offset="1" stop-color="#7a4a2c"/></linearGradient>
    <clipPath id="doorClip"><rect x="322" y="268" width="76" height="154"/></clipPath>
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

    <!-- distant neighbours (right) -->
    <g>
      <rect x="610" y="374" width="58" height="58" fill="#c9795f"/><rect x="606" y="368" width="66" height="8" fill="#a85f48"/>
      <rect x="668" y="352" width="56" height="80" fill="#d99a7b"/><rect x="690" y="340" width="16" height="13" rx="2" fill="#6a7fb4"/>
      <g fill="#f3d9b5"><rect x="620" y="388" width="10" height="12"/><rect x="644" y="388" width="10" height="12"/><rect x="680" y="368" width="10" height="12"/><rect x="702" y="368" width="10" height="12"/><rect x="680" y="396" width="10" height="12"/><rect x="702" y="396" width="10" height="12"/></g>
    </g>

    <!-- school building -->
    <g id="school">
      <rect x="110" y="422" width="500" height="28" fill="#cfd4df"/>
      <!-- wings (right wing mirrors the left; signs are drawn separately so text is not flipped) -->
      <g id="wing">
        <rect x="120" y="244" width="176" height="180" fill="#eceff5"/>
        <rect x="116" y="237" width="184" height="9" rx="2" fill="#f8f9fc"/><rect x="120" y="246" width="176" height="3" fill="#c9cfdb"/>
        <rect x="126" y="252" width="164" height="24" rx="2" fill="#fff"/>
        <rect x="196" y="280" width="34" height="128" fill="#d3d8e3"/>
        <g fill="url(#glassG)" stroke="#5d6577" stroke-width="3">
          <rect x="138" y="286" width="30" height="42" rx="1"/><rect x="258" y="286" width="30" height="42" rx="1"/>
          <rect x="198" y="284" width="30" height="58" rx="1"/><rect x="198" y="346" width="30" height="58" rx="1"/>
          <rect x="138" y="352" width="30" height="52" rx="1"/><rect x="258" y="352" width="30" height="52" rx="1"/>
        </g>
        <g stroke="#fff" stroke-opacity=".35" stroke-width="2"><path d="M144 330 l18 -40M264 330 l18 -40M204 340 l18 -52M204 402 l18 -52M144 400 l18 -44M264 400 l18 -44"/></g>
        <rect x="120" y="408" width="176" height="16" fill="#59627a"/>
        <g fill="#363d52"><rect x="140" y="412" width="30" height="8"/><rect x="248" y="412" width="30" height="8"/></g>
        <rect x="288" y="244" width="8" height="180" fill="#101b3d" opacity=".1"/>
      </g>
      <use href="#wing" transform="translate(720 0) scale(-1 1)"/>
      <g font-family="Bricolage Grotesque, system-ui, sans-serif" font-weight="800" font-size="13" letter-spacing=".4" text-anchor="middle">
        <text x="208" y="269"><tspan fill="#d6223a">VPS </tspan><tspan fill="#1f4aa8">G</tspan><tspan fill="#101b3d">LOBAL SCHOOL</tspan></text>
        <text x="512" y="269"><tspan fill="#d6223a">VPS </tspan><tspan fill="#1f4aa8">G</tspan><tspan fill="#101b3d">LOBAL SCHOOL</tspan></text>
      </g>

      <!-- entrance portico -->
      <path d="M284 253 L360 203 L436 253Z" fill="#e4e8ef" stroke="#c4cad8" stroke-width="2"/>
      <path d="M298 248 L360 211 L422 248Z" fill="#f1f3f8"/>
      <circle cx="360" cy="236" r="14" fill="#fff" stroke="#101b3d" stroke-width="3"/>
      <g id="hands" stroke="#101b3d" stroke-linecap="round">
        <line id="hh" x1="360" y1="236" x2="360" y2="229" stroke-width="3"/>
        <line id="mh" x1="360" y1="236" x2="360" y2="226" stroke-width="2"/>
      </g>
      <circle cx="360" cy="236" r="2" fill="#d6223a"/>
      <rect x="288" y="253" width="144" height="11" fill="url(#woodG)"/>
      <rect x="296" y="264" width="128" height="158" fill="#e6e9f0"/>
      <rect x="322" y="268" width="76" height="154" fill="#2a3340"/>
      <rect x="325" y="271" width="33" height="149" fill="url(#doorG)"/><rect x="362" y="271" width="33" height="149" fill="url(#doorG)"/>
      <rect x="357" y="268" width="6" height="154" fill="#c9ced8"/>
      <g clip-path="url(#doorClip)"><rect class="glint" x="300" y="268" width="22" height="154" fill="#fff" opacity=".18" transform="skewX(-18)"/></g>
      <rect x="296" y="264" width="10" height="158" fill="url(#woodG)"/><rect x="414" y="264" width="10" height="158" fill="url(#woodG)"/>
      <rect x="312" y="264" width="6" height="158" fill="url(#woodG)"/><rect x="402" y="264" width="6" height="158" fill="url(#woodG)"/>
      <!-- steps -->
      <g fill="#a9b0c0"><rect x="312" y="422" width="96" height="6"/><rect x="308" y="428" width="104" height="6" fill="#9aa2b4"/><rect x="304" y="434" width="112" height="6"/><rect x="300" y="440" width="120" height="6" fill="#9aa2b4"/></g>
      <g fill="#fff" opacity=".35"><rect x="312" y="422" width="96" height="1.5"/><rect x="308" y="428" width="104" height="1.5"/><rect x="304" y="434" width="112" height="1.5"/><rect x="300" y="440" width="120" height="1.5"/></g>
    </g>

    <!-- flag on the portico -->
    <g id="flag">
      <rect x="359" y="138" width="3" height="68" fill="#5a6684"/><circle cx="360.5" cy="137" r="3" fill="#ffc233"/>
      <g class="wave"><rect x="362" y="141" width="40" height="8" fill="#ff9933"/><rect x="362" y="149" width="40" height="8" fill="#fff"/><rect x="362" y="157" width="40" height="8" fill="#138808"/>
      <circle cx="382" cy="153" r="3" fill="none" stroke="#000a8c" stroke-width="1"/></g>
    </g>

    <!-- ground -->
    <rect x="0" y="448" width="720" height="112" fill="#4fbd8b"/>
    <path d="M300 450 H420 L470 560 H250Z" fill="#f2dcb0"/>
    <path d="M0 500 H720" stroke="#42a97a" stroke-width="3" stroke-dasharray="2 14" stroke-linecap="round"/>

    <!-- playground (left) -->
    <g id="playground">
      <g fill="#1f5b4a"><rect x="28" y="388" width="4" height="64"/><rect x="64" y="388" width="4" height="64"/><rect x="82" y="374" width="4" height="78"/><rect x="104" y="374" width="4" height="78"/></g>
      <path d="M72 356 L95 318 L118 356Z" fill="#2fb872"/><path d="M70 356 q6 8 12 0 q6 8 12 0 q6 8 12 0 q6 8 12 0 v4 h-48z" fill="#e8283a"/>
      <path d="M22 372 L48 314 L74 372Z" fill="#ffd23a"/><path d="M20 372 q7 9 14 0 q7 9 14 0 q7 9 14 0 q7 9 14 0 v5 h-56z" fill="#1fa86a"/>
      <rect x="26" y="388" width="46" height="6" rx="2" fill="#1fa86a"/>
      <path d="M62 398 Q98 402 116 448" fill="none" stroke="#2457e6" stroke-width="12" stroke-linecap="round"/>
      <path d="M62 398 Q98 402 116 448" fill="none" stroke="#e8283a" stroke-width="12" stroke-dasharray="24 24" stroke-linecap="round"/>
      <path d="M34 396 Q14 416 8 448" fill="none" stroke="#ffc233" stroke-width="9" stroke-linecap="round"/>
    </g>

    <!-- trees -->
    <g><rect x="248" y="396" width="7" height="56" fill="#8a5a36"/><circle cx="252" cy="384" r="24" fill="#2fa56f"/><circle cx="236" cy="396" r="15" fill="#3bb87e"/><circle cx="270" cy="398" r="14" fill="#3bb87e"/></g>
    <g><rect x="446" y="426" width="3" height="26" fill="#8a5a36"/><circle cx="447.5" cy="420" r="11" fill="#3bb87e"/></g>
    <g class="palm"><path d="M648 452 Q652 416 650 378" fill="none" stroke="#8a6a45" stroke-width="6" stroke-linecap="round"/>
      <g fill="#2fa56f"><ellipse cx="632" cy="376" rx="20" ry="6" transform="rotate(-28 632 376)"/><ellipse cx="668" cy="376" rx="20" ry="6" transform="rotate(28 668 376)"/><ellipse cx="640" cy="368" rx="18" ry="6" transform="rotate(-62 640 368)"/><ellipse cx="660" cy="368" rx="18" ry="6" transform="rotate(62 660 368)"/><ellipse cx="650" cy="364" rx="6" ry="16"/></g></g>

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
