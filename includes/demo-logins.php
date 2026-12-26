<?php
declare(strict_types=1);
/** Demo-only helper: a tidy table of sample logins with a button that fills the login form. Never shown outside demo mode. */
function demo_logins(string $kind): void {
    if (!cfg('portal.demo_mode')) return;
    $groups = $kind === 'staff' ? [
        'Office' => [
            ['admin@vps.demo', 'Office administrator', 'Everything, plus staff accounts and teacher roster'],
            ['admissions@vps.demo', 'Admissions officer', 'Enquiries and applications'],
            ['accounts@vps.demo', 'Accountant', 'Payments and fees'],
        ],
        'Leadership' => [
            ['principal@vps.demo', 'Principal', 'Views everything, changes nothing'],
            ['management@vps.demo', 'Management', 'Reports only'],
        ],
        'Teachers' => [
            ['anita@vps.demo', 'Anita Rao', 'Class 3'],
            ['rakesh@vps.demo', 'Rakesh Menon', 'Class 1 and 2'],
            ['meena@vps.demo', 'Meena Joshi', 'Class 6 and 7 (absent today, so others can cover)'],
            ['suman@vps.demo', 'Suman Pillai', 'Nursery, LKG and UKG'],
        ],
    ] : [
        'Parents' => [
            ['9000000001', 'Rahul Verma', 'Child enrolled, a fee is due, and a seat is offered for another child'],
            ['9000000002', 'Priya Singh', 'Application not finished yet'],
            ['9000000003', 'Amit Sharma', 'Application submitted'],
            ['9000000004', 'Neha Gupta', 'One application in review, one child enrolled'],
        ],
    ];
    $note = $kind === 'staff' ? 'Password for every account: <b>demo123</b>' : 'Code for every number: <b>123456</b>';
    echo '<div class="demo-box" data-kind="' . e($kind) . '"><div class="demo-head"><strong>Demo logins</strong><span>' . $note . '</span></div>';
    foreach ($groups as $title => $rows) {
        echo '<table class="demo-tbl"><caption>' . e($title) . '</caption><tbody>';
        foreach ($rows as [$id, $who, $what]) {
            echo '<tr><td><b>' . e($who) . '</b> <span class="demo-id">' . e($id) . '</span><small>' . e($what) . '</small></td><td><button type="button" class="demo-use" data-id="' . e($id) . '">Use</button></td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '<p class="demo-foot">Demo only. These are made-up people. A real school gives every person a private login.</p></div>';
    echo '<script>document.querySelectorAll(".demo-box[data-kind=' . e($kind) . '] .demo-use").forEach(function(b){b.addEventListener("click",function(){'
       . ($kind === 'staff'
          ? 'var e=document.getElementById("em"),p=document.getElementById("pw");if(e)e.value=b.dataset.id;if(p)p.value="demo123";(p||e).focus();'
          : 'var m=document.getElementById("m");if(m){m.value=b.dataset.id;m.focus();}')
       . 'var f=document.querySelector("form");if(f)f.scrollIntoView({behavior:"smooth",block:"center"});});});</script>';
}
