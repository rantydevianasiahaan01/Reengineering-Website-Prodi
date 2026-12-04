// Ilustrasi dekoratif hero halaman — padanan partials/hero-art.blade.php (desain Sprint 3).
// <HeroArt art="dokumen | dosen | orang | riset | alumni | kalender" />

function Dosen() {
    return (
        <>
            <g fillOpacity=".55">
                <path d="M150 300a62 62 0 0 1 124 0z" fill="#3B4FC2" />
                <circle cx="212" cy="122" r="34" fill="#8C6BD0" /><path d="M178 118a34 34 0 0 1 68 0c-10-12-22-16-34-16s-24 4-34 16z" fill="#2E2A86" />
                <path d="M370 300a62 62 0 0 1 124 0z" fill="#E0417A" />
                <path d="M386 156c0-34 20-54 46-54s46 20 46 54v62h-92z" fill="#2B8FA8" />
                <circle cx="432" cy="152" r="32" fill="#C45AA6" />
            </g>
            <g fill="none" stroke="#2E2A86" strokeWidth="3" strokeLinecap="round" strokeOpacity=".7">
                <path d="M200 132q12 10 24 0" /><path d="M420 162q12 10 24 0" />
            </g>
            <g fill="#2E2A86" fillOpacity=".7"><circle cx="201" cy="120" r="3.5" /><circle cx="223" cy="120" r="3.5" /><circle cx="421" cy="150" r="3.5" /><circle cx="443" cy="150" r="3.5" /></g>
        </>
    );
}

function Orang() {
    return (
        <>
            <g fillOpacity=".55">
                <path d="M120 310a58 58 0 0 1 116 0z" fill="#8E6BC9" />
                <circle cx="178" cy="150" r="30" fill="#C07AB8" /><path d="M148 146a30 30 0 0 1 60 0c-9-11-19-14-30-14s-21 3-30 14z" fill="#3A2E9E" />
                <path d="M300 300a62 62 0 0 1 124 0z" fill="#2B8FA8" />
                <path d="M316 120c0-36 20-56 46-56s46 20 46 56v66h-92z" fill="#9B3FC2" />
                <circle cx="362" cy="118" r="32" fill="#C45AA6" />
                <path d="M480 300a54 54 0 0 1 108 0z" fill="#E0417A" />
                <circle cx="534" cy="150" r="30" fill="#C07AB8" /><path d="M504 146a30 30 0 0 1 60 0c-9-11-19-14-30-14s-21 3-30 14z" fill="#3A2E9E" />
            </g>
            <g fill="none" stroke="#3A2E9E" strokeWidth="3" strokeLinecap="round" strokeOpacity=".7"><path d="M168 162q10 8 20 0" /><path d="M352 130q10 8 20 0" /><path d="M524 162q10 8 20 0" /></g>
            <g fill="#3A2E9E" fillOpacity=".7"><circle cx="169" cy="150" r="3" /><circle cx="187" cy="150" r="3" /><circle cx="353" cy="118" r="3" /><circle cx="371" cy="118" r="3" /><circle cx="525" cy="150" r="3" /><circle cx="543" cy="150" r="3" /></g>
        </>
    );
}

function Riset() {
    const batang = [[100, 250, 120, '#3B67C9'], [160, 200, 170, '#3B7FC2'], [220, 270, 100, '#3E5BD6'], [280, 140, 230, '#A0587F'], [340, 190, 180, '#C2508A'], [400, 100, 270, '#3550D0']];
    return (
        <>
            <rect x="60" y="80" width="420" height="330" rx="22" fill="#fff" fillOpacity=".2" />
            <g fillOpacity=".75">{batang.map(([x, y, h, c]) => <rect key={x} x={x} y={y} width="40" height={h} rx="6" fill={c} />)}</g>
        </>
    );
}

function Alumni() {
    return (
        <>
            <g fillOpacity=".6">
                <path d="M200 280v-90h260v90c0 34-58 56-130 56s-130-22-130-56z" fill="#3A3FB0" />
                <path d="M120 140l210-96 210 96-210 96z" fill="#3B3FB8" />
            </g>
            <path d="M500 160v110" stroke="#A97A6E" strokeWidth="7" strokeOpacity=".8" />
            <circle cx="500" cy="290" r="22" fill="#A97A6E" fillOpacity=".85" />
        </>
    );
}

function Kalender() {
    const kotak = [];
    for (let r = 0; r < 3; r++) for (let c = 0; c < 5; c++) {
        const sorot = r === 1 && c === 3;
        kotak.push(<rect key={`${r}-${c}`} x={120 + c * 82} y={136 + r * 62} width="58" height="42" rx="9" fill={sorot ? '#A0587F' : '#3E57C9'} fillOpacity={sorot ? '.85' : '.45'} />);
    }
    return (
        <>
            <rect x="90" y="40" width="440" height="300" rx="20" fill="#fff" fillOpacity=".22" />
            <path d="M110 40h400a20 20 0 0 1 20 20v52H90V60a20 20 0 0 1 20-20z" fill="#C2508A" fillOpacity=".55" />
            {kotak}
        </>
    );
}

function Dokumen() {
    const warna = ['#8E6BC9', '#3C8FD6', '#C0508A'];
    return (
        <>
            {[[110, 60], [190, 190], [110, 330]].map(([x, y], i) => (
                <g key={i}>
                    <rect x={x} y={y} width="300" height="104" rx="14" fill="#fff" fillOpacity=".2" />
                    <circle cx={x + 30} cy={y + 30} r="13" fill={warna[i]} fillOpacity=".8" />
                    <rect x={x + 58} y={y + 22} width={i === 1 ? 100 : 210} height="9" rx="4.5" fill="#3E57C9" fillOpacity=".7" />
                    <rect x={x + 58} y={y + 46} width={i === 1 ? 200 : 130} height="8" rx="4" fill="#fff" fillOpacity=".25" />
                    <rect x={x + 58} y={y + 66} width="210" height="8" rx="4" fill="#fff" fillOpacity=".2" />
                </g>
            ))}
            <path d="M232 434l10 12 10-12z" fill="#3E57C9" fillOpacity=".6" />
        </>
    );
}

const GAMBAR = { dosen: Dosen, orang: Orang, riset: Riset, alumni: Alumni, kalender: Kalender, dokumen: Dokumen };

export default function HeroArt({ art = 'dokumen' }) {
    const Isi = GAMBAR[art] ?? Dokumen;
    const titik = [];
    for (let r = 0; r < 3; r++) for (let c = 0; c < 4; c++) titik.push(<circle key={`${r}${c}`} cx={102 + c * 16} cy={14 + r * 16} r="2.6" />);
    return (
        <div className="hero-art" aria-hidden="true">
            <svg viewBox="0 0 700 460" preserveAspectRatio="xMaxYMid meet" xmlns="http://www.w3.org/2000/svg">
                <path d="M330 60c90-70 250-60 320 40 60 86 40 210-30 290-80 92-230 110-320 40-80-62-90-190-50-270 18-36 46-72 80-100z" fill="#fff" fillOpacity=".07" />
                <g fill="#fff" fillOpacity=".35">{titik}</g>
                <path d="M205 380l5 13 13 5-13 5-5 13-5-13-13-5 13-5z" fill="#fff" fillOpacity=".3" />
                <Isi />
            </svg>
        </div>
    );
}
