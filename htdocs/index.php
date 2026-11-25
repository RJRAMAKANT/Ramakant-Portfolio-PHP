<?php
require __DIR__ . '/inc/init.php';
header('X-Content-Type-Options: nosniff');
try { $S = get_settings(); $projects = get_rows('projects'); $edu = get_rows('education'); $exp = get_rows('experience'); }
catch (Throwable $ex) {
  if (!file_exists(__DIR__ . '/storage/installed.lock') && file_exists(__DIR__ . '/install.php')) { header('Location: install.php'); exit; }
  http_response_code(503); echo 'The site is temporarily unavailable. Please try again soon.'; exit;
}
require_once __DIR__ . '/inc/schema.php'; require_once __DIR__ . '/inc/track.php';
try { track_visit(); } catch (Throwable $ex) { }
try { $skills = get_rows('skills'); } catch (Throwable $ex) { $skills = default_rows('skills'); }
try { $certs = get_rows('certificates'); } catch (Throwable $ex) { $certs = default_rows('certificates'); }
try { $vtotal = visit_totals()['uniques']; } catch (Throwable $ex) { $vtotal = 0; }
$J = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$PJ = json_encode(array_map(fn($r) => [e($r['icon']), e($r['title']), e($r['cats']), e($r['short_desc']), e($r['long_desc']), array_values(array_filter(array_map(fn($x) => e(trim($x)), explode(',', (string)$r['tags'])), fn($x) => $x !== ''))], $projects), $J);
$ROLES = json_encode(lines($S['hero_roles']) ?: [$S['brand_name']], $J);
$CHK = json_encode(array_map('e', lines($S['about_checks'])), $J);
$SK = ['top' => [], 'logo' => [], 'icon' => []];
foreach ($skills as $r) {
  if ($r['kind'] === 'top') $SK['top'][] = ['n' => e($r['name']), 'p' => max(0, min(100, (int)$r['percent'])), 'l' => array_map(fn($s) => 'assets/logos/' . $s . '.png', logos_clean($r['logos'], 3))];
  elseif ($r['kind'] === 'logo') { $u = safe_upload((string)$r['image']); if (!$u) { $sl = logos_clean($r['logos'], 1); $u = $sl ? 'assets/logos/' . $sl[0] . '.png' : ''; } if ($u) $SK['logo'][] = ['n' => e($r['name']), 'u' => $u]; }
  elseif ($r['kind'] === 'icon') $SK['icon'][] = ['n' => e($r['name']), 'i' => preg_replace('/[^a-z]/', '', (string)$r['icon'])];
}
$SKJ = json_encode($SK, $J);
$ORB1 = json_encode(logos_clean($S['orbit_outer'], 6), $J); $ORB2 = json_encode(logos_clean($S['orbit_inner'], 6), $J);
$SITEJ = json_encode(['email' => $S['email'], 'phone' => $S['phone'], 'youtube' => safe_url($S['youtube']), 'instagram' => safe_url($S['instagram']), 'github' => safe_url($S['github']), 'linkedin' => safe_url($S['linkedin']), 'location' => $S['location_text']], $J);
$cats = []; foreach ($projects as $r) foreach (preg_split('/\s+/', trim($r['cats'])) as $c) if ($c !== '') $cats[$c] = 1;
$photo = ($S['photo'] && preg_match('#^uploads/[A-Za-z0-9_.-]+$#', $S['photo'])) ? $S['photo'] : '';
$lat = trim($S['map_lat']); $lng = trim($S['map_lng']); $hasMap = is_numeric($lat) && is_numeric($lng);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<script>try{var s=localStorage.getItem('rj-theme');if(s)document.documentElement.dataset.theme=s}catch(e){}</script>
<title><?= e($S['site_title']) ?></title>
<meta name="description" content="<?= e($S['hero_lead']) ?>">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;600;700&family=Manrope:wght@400;500;700&display=swap" rel="stylesheet">
<style>
:root{color-scheme:dark;--bg:#050a17;--bg2:#0a1428;--tx:#eaf1ff;--mut:#93a4c8;--t:#2dd4bf;--a:#f5b942;--v:#8b7bff;--r:#ff7a90;--gl:rgba(14,26,54,.62);--bd:rgba(150,180,255,.16);--on:#04101a;--nv:rgba(5,10,23,.55);--vg:rgba(5,10,23,.7);box-sizing:border-box;padding-top:env(safe-area-inset-top,0px);padding-bottom:env(safe-area-inset-bottom,0px)}
@media(prefers-color-scheme:light){:root:not([data-theme="dark"]){color-scheme:light;--bg:#eef3ff;--bg2:#e0e9ff;--tx:#0c1a3a;--mut:#4a5b80;--t:#0d9488;--a:#b7791f;--v:#6d5bf0;--r:#e5484d;--gl:rgba(255,255,255,.72);--bd:rgba(30,50,110,.16);--on:#fff;--nv:rgba(238,243,255,.72);--vg:rgba(238,243,255,.55)}}
:root[data-theme="light"]{color-scheme:light;--bg:#eef3ff;--bg2:#e0e9ff;--tx:#0c1a3a;--mut:#4a5b80;--t:#0d9488;--a:#b7791f;--v:#6d5bf0;--r:#e5484d;--gl:rgba(255,255,255,.72);--bd:rgba(30,50,110,.16);--on:#fff;--nv:rgba(238,243,255,.72);--vg:rgba(238,243,255,.55)}
*{box-sizing:border-box;margin:0}
html{scroll-behavior:smooth;scroll-padding-top:70px}
body{background:var(--bg);color:var(--tx);font-family:'Manrope',system-ui,sans-serif;line-height:1.7;overflow-x:hidden}
h1,h2,h3,.logo{font-family:'Sora',system-ui,sans-serif}
#bg{position:fixed;inset:0;width:100%;height:100%;z-index:0}
.vig{position:fixed;inset:0;z-index:1;pointer-events:none;background:radial-gradient(ellipse at 50% 40%,transparent 35%,var(--vg) 100%)}
main,footer,nav{position:relative;z-index:2}
#prog{position:fixed;top:0;left:0;height:3px;width:0;z-index:40;background:linear-gradient(90deg,var(--t),var(--v),var(--a))}
nav{position:fixed;top:0;left:0;right:0;z-index:30;display:flex;justify-content:space-between;align-items:center;padding:calc(12px + env(safe-area-inset-top,0px)) 5vw 12px;backdrop-filter:blur(16px);background:var(--nv);border-bottom:1px solid var(--bd)}
.logo{font-weight:700;font-size:1.25rem;display:flex;align-items:center;gap:10px;color:var(--tx);text-decoration:none}
.logo i{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;background:linear-gradient(135deg,var(--t),var(--v));color:var(--on);font-style:normal;font-size:.95rem}
nav ul{display:flex;gap:6px;list-style:none;padding:0}
nav ul a{color:var(--mut);text-decoration:none;font-size:.9rem;padding:8px 14px;border-radius:99px;transition:.25s}
nav ul a:hover,nav ul a.on{color:var(--tx);background:rgba(255,255,255,.08)}
.hire{padding:9px 20px;border-radius:99px;background:linear-gradient(120deg,var(--t),var(--v));color:var(--on);font-weight:700;font-size:.88rem;text-decoration:none;transition:.3s}
.hire:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(45,212,191,.45)}
section{padding:120px 6vw 50px;max-width:1240px;margin:auto}
#hero{min-height:100svh;display:flex;flex-direction:column;justify-content:center;padding-top:130px}
.pill{display:inline-flex;gap:10px;align-items:center;align-self:flex-start;padding:7px 16px;border-radius:99px;border:1px solid var(--bd);background:var(--gl);backdrop-filter:blur(10px);font-size:.85rem;color:var(--mut)}
.live{width:8px;height:8px;border-radius:50%;background:var(--t);animation:pl 2s infinite}
@keyframes pl{0%{box-shadow:0 0 0 0 rgba(45,212,191,.7)}100%{box-shadow:0 0 0 12px transparent}}
h1{font-size:clamp(2.6rem,7.2vw,5.6rem);line-height:1.04;font-weight:700;margin:22px 0 16px;letter-spacing:-.025em;max-width:13ch}
h1 span{background:linear-gradient(100deg,var(--t),var(--v) 50%,var(--a));background-size:200% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:fl 7s linear infinite}
@keyframes fl{to{background-position:200% 0}}
.lead{font-size:clamp(1.05rem,2vw,1.3rem);color:var(--mut);max-width:44ch}
.role{margin-top:14px;font:600 1.15rem 'Sora';color:var(--t);min-height:1.8em}
.role:after{content:'';display:inline-block;width:2px;height:1.1em;background:var(--t);margin-left:4px;vertical-align:-3px;animation:bk 1s steps(1) infinite}
@keyframes bk{50%{opacity:0}}
.btns{display:flex;gap:14px;flex-wrap:wrap;margin-top:28px}
.btn{padding:14px 28px;border-radius:14px;font-weight:700;text-decoration:none;color:var(--on);background:linear-gradient(120deg,var(--t),var(--v));transition:.3s;box-shadow:0 10px 34px rgba(139,123,255,.35)}
.btn:hover{transform:translateY(-4px)}
.btn.o{background:var(--gl);color:var(--tx);border:1px solid var(--bd);box-shadow:none;backdrop-filter:blur(10px)}
.strip{display:flex;gap:14px;flex-wrap:wrap;margin-top:46px}
.strip div{padding:16px 22px;border-radius:18px;background:var(--gl);border:1px solid var(--bd);backdrop-filter:blur(12px);min-width:130px}
.strip b{font:700 1.7rem 'Sora';color:var(--a);display:block}
.strip span{font-size:.82rem;color:var(--mut)}
h2{font-size:clamp(1.9rem,4.4vw,3rem);font-weight:700;letter-spacing:-.02em;margin-bottom:12px}
.sub{color:var(--mut);max-width:56ch;margin-bottom:34px}
.glass{background:var(--gl);border:1px solid var(--bd);border-radius:24px;padding:28px;backdrop-filter:blur(14px);transition:transform .25s ease,border-color .3s,box-shadow .3s;will-change:transform}
.glass:hover{border-color:rgba(45,212,191,.5);box-shadow:0 24px 60px rgba(0,0,0,.4),0 0 40px rgba(45,212,191,.1)}
.two{display:grid;grid-template-columns:1fr 1fr;gap:26px;align-items:stretch}
.two p{color:var(--mut);margin-bottom:14px}
.mono{width:110px;height:110px;border-radius:30px;display:grid;place-items:center;font:700 2.6rem 'Sora';background:linear-gradient(135deg,var(--t),var(--v),var(--r));color:var(--on);margin-bottom:20px;animation:bob 4s ease-in-out infinite;box-shadow:0 20px 50px rgba(139,123,255,.4)}
@keyframes bob{50%{transform:translateY(-10px) rotate(3deg)}}
.chk{list-style:none;padding:0;display:grid;gap:10px;margin-top:8px}
.chk li{display:flex;gap:12px;align-items:center;color:var(--tx)}
.chk svg{width:22px;height:22px;flex:none;stroke:var(--t);fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:22px}
.pj h3{font-size:1.1rem;margin:16px 0 6px}
.pj p{color:var(--mut);font-size:.93rem}
.ic{width:60px;height:60px;border-radius:18px;display:grid;place-items:center;background:linear-gradient(135deg,rgba(45,212,191,.2),rgba(139,123,255,.2));border:1px solid var(--bd);transform:translateZ(40px)}
.ic svg{width:30px;height:30px;stroke:var(--t);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.ic svg .a{stroke:var(--a)}
.ecg{stroke-dasharray:70;animation:dr 2.4s linear infinite}
@keyframes dr{from{stroke-dashoffset:140}to{stroke-dashoffset:0}}
.sp{transform-origin:center;animation:sp 8s linear infinite}
@keyframes sp{to{transform:rotate(360deg)}}
.pu{transform-origin:center;animation:pu 2s ease-in-out infinite}
@keyframes pu{50%{transform:scale(1.18)}}
.mv{animation:mv 2.4s ease-in-out infinite}
@keyframes mv{50%{transform:translate(4px,-4px)}}
.tags{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
.tags i{font-style:normal;font-size:.76rem;padding:4px 12px;border-radius:99px;border:1px solid var(--bd);color:var(--a)}
.rings{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:20px}
.rg{text-align:center;padding:24px 16px}
.rg svg{width:112px;height:112px;transform:rotate(-90deg)}
.rg circle{fill:none;stroke-width:8;stroke-linecap:round}
.rg .bgc{stroke:var(--bd)}
.rg .fg{stroke-dasharray:289;stroke-dashoffset:289;transition:stroke-dashoffset 1.8s cubic-bezier(.2,.8,.2,1)}
.rg.on .fg{stroke-dashoffset:var(--o)}
.rg b{display:block;font:700 1.15rem 'Sora';margin-top:10px}
.rg span{font-size:.82rem;color:var(--mut)}
.chips{display:flex;flex-wrap:wrap;gap:10px;margin-top:26px}
.chips span{padding:9px 18px;border-radius:99px;border:1px solid var(--bd);background:var(--gl);backdrop-filter:blur(8px);font-size:.9rem;transition:.25s}
.chips span:hover{border-color:var(--a);color:var(--a);transform:translateY(-4px)}
.tl{position:relative;padding-left:32px}
.tl:before{content:'';position:absolute;left:5px;top:6px;bottom:6px;width:2px;background:linear-gradient(var(--t),var(--v),var(--a))}
.tl .glass{margin-bottom:20px;position:relative}
.tl .glass:before{content:'';position:absolute;left:-34px;top:30px;width:14px;height:14px;border-radius:50%;background:var(--a);box-shadow:0 0 0 5px var(--bg),0 0 18px var(--a)}
.tl small{color:var(--a);font-weight:700}
.tl h3{font-size:1.1rem;margin:4px 0}
.tl p{color:var(--mut);font-size:.93rem}
.ct{display:grid;grid-template-columns:1.1fr .9fr;gap:26px}
.row{display:flex;gap:14px;align-items:center;margin-bottom:16px}
.row .ic{width:48px;height:48px;border-radius:14px;transform:none}
.row .ic svg{width:22px;height:22px}
.row a,.row span{color:var(--tx);text-decoration:none}
.row a:hover{color:var(--t)}
.big{font:700 clamp(1.6rem,3.4vw,2.4rem)/1.2 'Sora';margin-bottom:12px}
footer{text-align:center;padding:50px 6vw calc(40px + env(safe-area-inset-bottom,0px));color:var(--mut);font-size:.88rem}
.rv{opacity:0;transform:translateY(40px);transition:opacity .9s,transform .9s cubic-bezier(.2,.8,.2,1)}
.rv.on{opacity:1;transform:none}
a:focus-visible,.btn:focus-visible{outline:2px solid var(--t);outline-offset:3px}
@media(max-width:860px){nav ul{display:none}.two,.ct{grid-template-columns:1fr}h1{max-width:none}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}.rv{opacity:1;transform:none}}

.mqw{overflow:hidden;padding:46px 0;margin:8px -6vw 0;-webkit-mask-image:linear-gradient(90deg,transparent,#000 7%,#000 93%,transparent);mask-image:linear-gradient(90deg,transparent,#000 7%,#000 93%,transparent)}
.trk{display:flex;gap:22px;width:max-content;animation:rt 40s linear infinite;padding-left:22px}
.trk.s{animation-duration:55s}
.trk:hover{animation-play-state:paused}
@keyframes rt{from{transform:translateX(-50%)}to{transform:translateX(0)}}
.sk{width:168px;flex:none;padding:22px 12px 18px;text-align:center;border-radius:22px;background:var(--gl);border:1px solid var(--bd);backdrop-filter:blur(12px);transition:transform .35s cubic-bezier(.2,.8,.2,1),box-shadow .35s,border-color .35s;cursor:pointer}
.sk:hover{transform:scale(1.3);position:relative;z-index:5;border-color:var(--c);box-shadow:0 22px 60px rgba(0,0,0,.55),0 0 42px var(--c)}
.sk img,.sk svg{width:64px;height:64px;animation:skf 3s ease-in-out infinite;filter:drop-shadow(0 6px 14px var(--c))}
.sk svg{stroke:var(--c);fill:none;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
.sk svg .a{stroke:var(--a)}
.sk:nth-child(2n) img,.sk:nth-child(2n) svg{animation-delay:-1s}.sk:nth-child(3n) img,.sk:nth-child(3n) svg{animation-delay:-2s}
.sk:hover img,.sk:hover svg{animation:skh 1s ease-in-out infinite}
@keyframes skf{50%{transform:translateY(-9px) rotate(6deg)}}
@keyframes skh{0%,100%{transform:scale(1.1) rotate(-8deg)}50%{transform:scale(1.2) rotate(8deg)}}
.sk b{display:block;font:600 .95rem 'Sora';margin-top:12px}

.nr{display:flex;gap:12px;align-items:center}
.tg{width:42px;height:42px;border-radius:50%;border:1px solid var(--bd);background:var(--gl);color:var(--a);cursor:pointer;display:grid;place-items:center;backdrop-filter:blur(10px);transition:.3s}
.tg:hover{transform:rotate(25deg) scale(1.1);border-color:var(--a)}
.tg svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.tg .ry{transform-origin:12px 12px;animation:sp 12s linear infinite}
.ph{position:relative;width:min(250px,72%);aspect-ratio:1;margin:8px auto 22px}
.phr{position:absolute;inset:-8px;border-radius:50%;background:conic-gradient(var(--t),var(--v),var(--a),var(--r),var(--t));animation:sp 6s linear infinite}
.ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;border-radius:50%;border:5px solid var(--bg)}
.ph .b{position:absolute;padding:6px 14px;border-radius:99px;background:var(--gl);border:1px solid var(--bd);backdrop-filter:blur(10px);font:700 .8rem 'Sora';animation:bob 4s ease-in-out infinite}
.b1{top:6%;right:-14%;color:var(--t)}.b2{bottom:12%;left:-16%;color:var(--a);animation-delay:-2s}.b3{bottom:-3%;right:6%;color:var(--v);animation-delay:-1s}
.chg{display:block;margin:0 auto 20px;padding:8px 18px;border-radius:99px;border:1px dashed var(--bd);background:none;color:var(--mut);cursor:pointer;font:inherit;font-size:.82rem;transition:.25s}
.chg:hover{color:var(--t);border-color:var(--t)}
.edu{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:22px}
.edu .glass h3{font-size:1.1rem;margin:16px 0 4px}.edu .glass small{color:var(--a);font-weight:700}.edu .glass p{color:var(--mut);font-size:.92rem}
.sk.wk{width:310px;text-align:left;padding:28px 26px;white-space:normal;position:relative;overflow:hidden}
.sk.wk:before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--c),var(--v))}
.sk.wk:hover{transform:scale(1.12)}
.wk .ic svg,.wk:hover .ic svg{width:30px;height:30px;animation:none;filter:none;stroke:var(--c)}
.wk .ic{border-color:var(--c)}
.trk.w{animation-duration:75s}

#cf{display:grid;gap:14px}
#cf input:not([type=radio]),#cf textarea{width:100%;padding:14px 18px;border-radius:14px;border:1px solid var(--bd);background:var(--gl);color:var(--tx);font:inherit;transition:.25s}
#cf input::placeholder,#cf textarea::placeholder{color:var(--mut)}
#cf input:focus,#cf textarea:focus{outline:none;border-color:var(--t);box-shadow:0 0 0 4px rgba(45,212,191,.18)}
#cf .bad{border-color:var(--r)!important;animation:shk .4s}
@keyframes shk{25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}
.pls{display:flex;flex-wrap:wrap;gap:8px}
.pls input{position:absolute;opacity:0;pointer-events:none}
.pls span{display:inline-block;padding:8px 16px;border-radius:99px;border:1px solid var(--bd);background:var(--gl);font-size:.86rem;cursor:pointer;transition:.25s}
.pls input:checked+span{background:linear-gradient(120deg,var(--t),var(--v));color:var(--on);border-color:transparent}
.pls input:focus-visible+span{outline:2px solid var(--t);outline-offset:2px}
#cf button{border:0;cursor:pointer;font:inherit;font-weight:700}
.fm{font-size:.88rem;min-height:1.4em;color:var(--mut)}.fm.ok{color:var(--t)}.fm.er{color:var(--r)}
#top{position:fixed;right:max(18px,env(safe-area-inset-right,0px));bottom:calc(18px + env(safe-area-inset-bottom,0px));width:52px;height:52px;border-radius:50%;border:1px solid var(--bd);background:var(--gl);backdrop-filter:blur(12px);color:var(--a);z-index:35;cursor:pointer;display:grid;place-items:center;opacity:0;transform:translateY(20px);pointer-events:none;transition:.4s}
#top.on{opacity:1;transform:none;pointer-events:auto}
#top svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;transition:.4s}
#top:hover{border-color:var(--a);box-shadow:0 0 30px rgba(245,185,66,.4)}
#top:hover svg{transform:translateY(-6px) scale(1.15)}
.spot{position:fixed;top:0;left:0;width:420px;height:420px;margin:-210px 0 0 -210px;border-radius:50%;pointer-events:none;z-index:1;background:radial-gradient(circle,rgba(45,212,191,.16),transparent 65%);display:none}
@media(hover:hover) and (pointer:fine){.spot{display:block}}

body.ld{overflow:hidden}
#ldr{position:fixed;inset:0;z-index:100;display:grid;place-items:center;background:radial-gradient(circle at 50% 45%,var(--bg2),var(--bg) 70%);transition:opacity .9s ease,transform .9s ease,visibility .9s}
#ldr.out{opacity:0;visibility:hidden;transform:scale(1.18)}
.lw{width:min(340px,82vw);text-align:center}
.orb{width:136px;height:136px;margin:0 auto 26px;position:relative;perspective:600px;transform-style:preserve-3d;display:grid;place-items:center}
.orb i{position:absolute;inset:0;border-radius:50%;border:3px solid transparent;border-top-color:var(--t);border-bottom-color:var(--v);animation:o1 2.4s linear infinite}
.orb i:nth-child(2){inset:12px;border-top-color:var(--a);border-bottom-color:var(--r);animation:o2 3s linear infinite}
.orb i:nth-child(3){inset:26px;border-top-color:var(--v);border-bottom-color:var(--t);animation:o3 1.8s linear infinite}
@keyframes o1{to{transform:rotateX(360deg) rotateZ(180deg)}}
@keyframes o2{to{transform:rotateY(360deg) rotateZ(-180deg)}}
@keyframes o3{to{transform:rotateZ(360deg)}}
.orb b{font:700 2rem 'Sora';background:linear-gradient(120deg,var(--t),var(--v),var(--a));-webkit-background-clip:text;background-clip:text;color:transparent;animation:pu 1.6s ease-in-out infinite}
.lecg{width:100%;height:50px;margin-bottom:14px}
.lecg path{fill:none;stroke:var(--t);stroke-width:3;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:420;stroke-dashoffset:420;animation:beat 2.2s linear infinite;filter:drop-shadow(0 0 6px var(--t))}
@keyframes beat{60%{stroke-dashoffset:0}100%{stroke-dashoffset:-420}}
.lbar{height:6px;border-radius:9px;background:var(--bd);overflow:hidden}
.lbar u{display:block;height:100%;width:0;border-radius:9px;background:linear-gradient(90deg,var(--t),var(--v),var(--a));box-shadow:0 0 16px var(--t)}
.lrow{display:flex;justify-content:space-between;margin-top:12px;font-size:.88rem;color:var(--mut)}
.lrow b{font-family:'Sora';color:var(--tx)}
#hero{position:relative}
.hi{opacity:0;transform:translateY(36px)}
body.go .hi{opacity:1;transform:none;transition:opacity .9s cubic-bezier(.2,.8,.2,1) var(--d),transform .9s cubic-bezier(.2,.8,.2,1) var(--d)}
.hc{position:absolute;right:5vw;bottom:13%;width:280px;padding:20px 22px;display:none}
@media(min-width:1250px){.hc{display:block}}
.hc{width:300px}
.hc .hh{display:flex;align-items:center;gap:10px;font:600 .9rem 'Sora';margin-bottom:14px}
.hc .hh em{margin-left:auto;font-style:normal;font-size:.7rem;color:var(--a);border:1px solid var(--bd);border-radius:99px;padding:2px 9px}
.hc .hn b{font:700 2.3rem 'Sora';color:var(--t);display:block;line-height:1.1}
.hc .hn span{font-size:.82rem;color:var(--mut)}
.bars{display:flex;align-items:flex-end;gap:7px;height:60px;margin:16px 0 8px}
.bars i{flex:1;height:var(--h);border-radius:6px 6px 2px 2px;background:linear-gradient(180deg,var(--t),var(--v));transform-origin:bottom;animation:br 2.4s ease-in-out infinite;animation-delay:var(--dl)}
@keyframes br{50%{transform:scaleY(.55)}}
.hc svg{width:100%;height:36px}
.hc svg path{fill:none;stroke:var(--a);stroke-width:2.4;stroke-linecap:round;stroke-linejoin:round;stroke-dasharray:300;animation:beat 2.6s linear infinite}
.hc .hf{display:flex;justify-content:space-between;font-size:.82rem;color:var(--mut);margin-top:6px}
.hc .hf b{color:var(--g,var(--t));font-family:'Sora'}
.cue{position:absolute;bottom:22px;left:50%;translate:-50% 0;width:26px;height:42px;border:2px solid var(--mut);border-radius:14px}
.cue:after{content:'';position:absolute;top:8px;left:50%;width:4px;height:8px;margin-left:-2px;border-radius:4px;background:var(--t);animation:wh 1.6s ease-in-out infinite}
@keyframes wh{0%{opacity:1;transform:translateY(0)}100%{opacity:0;transform:translateY(14px)}}

.rv{transition-delay:calc(var(--i,0)*.13s)}
.rv.l{transform:translateX(-90px) rotateY(14deg) scale(.94)}
.rv.r{transform:translateX(90px) rotateY(-14deg) scale(.94)}
.rv.z{transform:scale(.6) rotate(-6deg)}
.rv.f{transform:perspective(800px) rotateX(-75deg) translateY(30px);transform-origin:top center}
.rv.on{opacity:1;transform:none}
.rv.done{transition:transform .25s ease,border-color .3s,box-shadow .3s,opacity .3s;transition-delay:0s}
.orbit{position:relative;width:250px;height:250px;margin:4px auto 8px}
.orbit:before,.orbit:after{content:'';position:absolute;border-radius:50%;border:1px dashed var(--bd);left:50%;top:50%;translate:-50% -50%}
.orbit:before{width:124px;height:124px}.orbit:after{width:212px;height:212px}
.core{position:absolute;left:50%;top:50%;width:62px;height:62px;margin:-31px;border-radius:50%;display:grid;place-items:center;font:700 1.2rem 'Sora';color:var(--on);background:linear-gradient(135deg,var(--t),var(--v),var(--r));box-shadow:0 0 40px var(--v);animation:pu 2.4s ease-in-out infinite}
.rng{position:absolute;inset:0;animation:rg 26s linear infinite}
.rng.b{animation-duration:18s;animation-direction:reverse}
@keyframes rg{to{transform:rotate(360deg)}}
.rng span{position:absolute;left:50%;top:50%;width:40px;height:40px;margin:-20px}
.rng span i{display:grid;place-items:center;width:40px;height:40px;border-radius:50%;background:var(--gl);border:1px solid var(--bd);backdrop-filter:blur(8px);box-shadow:0 6px 18px rgba(0,0,0,.25);animation:rv2 26s linear infinite}
.rng.b span i{animation-duration:18s;animation-direction:reverse}
@keyframes rv2{to{transform:rotate(-360deg)}}
.rng img{width:24px;height:24px}
.exp small{display:block;color:var(--mut);font-size:.78rem;margin-bottom:6px;text-align:center}
.tg2{display:flex;flex-wrap:wrap;gap:6px;justify-content:center}
.tg2 i{font-style:normal;font-size:.74rem;padding:4px 10px;border-radius:99px;border:1px solid var(--bd);color:var(--a);animation:bob 3.5s ease-in-out infinite}
.tg2 i:nth-child(2){animation-delay:-1.2s}.tg2 i:nth-child(3){animation-delay:-2.4s}
.map{margin-top:26px;padding:22px}
.mh{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.mh h3{font-size:1.15rem}.mh a{color:var(--t);font-size:.9rem;text-decoration:none}.mh a:hover{text-decoration:underline}
.map iframe{display:block;width:100%;height:340px;border:0;border-radius:16px;background:var(--bg2)}
.dk .map iframe{filter:invert(.9) hue-rotate(180deg) saturate(.8) brightness(.95)}

.vw{text-align:center;margin-top:6px}
.vw .btn{display:inline-flex;gap:10px;align-items:center}
.ar{display:inline-block;animation:arr 1.4s ease-in-out infinite}
@keyframes arr{50%{transform:translateX(7px)}}
#all{display:none}
body.pg2 #home{display:none}
body.pg2 #all{display:block}
.ap{padding-top:130px;min-height:100svh}
.bk{cursor:pointer;font:inherit;font-weight:700;margin-bottom:26px;border:1px solid var(--bd)}
.bkw{text-align:center;margin-top:44px}
.bkw .bk{border:0;margin:0}
.fl{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:28px}
.fl button{padding:9px 22px;border-radius:99px;border:1px solid var(--bd);background:var(--gl);color:var(--mut);cursor:pointer;font:inherit;font-size:.9rem;transition:.25s;backdrop-filter:blur(8px)}
.fl button:hover{color:var(--tx);border-color:var(--t)}
.fl button.on{background:linear-gradient(120deg,var(--t),var(--v));color:var(--on);border-color:transparent}
.apg{display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:24px}
.apc{position:relative;overflow:hidden;padding:28px}
.apc:before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--c),var(--v))}
.apc .tp{display:flex;justify-content:space-between;align-items:center}
.apc .cat{font-size:.78rem;font-weight:700;color:var(--c);text-transform:capitalize}
.apc .ic{border-color:var(--c)}.apc .ic svg{stroke:var(--c)}
.apc h3{font-size:1.2rem;margin:16px 0 6px}
.apc p{color:var(--mut);font-size:.93rem;margin-bottom:8px}
.apc:hover{box-shadow:0 24px 60px rgba(0,0,0,.4),0 0 40px var(--c)}
.pop{animation:pop .55s cubic-bezier(.2,.8,.2,1)}
@keyframes pop{from{opacity:0;transform:scale(.85) translateY(24px)}}
#chr{position:fixed;inset:0;width:100%;height:100%;z-index:4;pointer-events:none;opacity:0;transition:opacity 1.2s .5s}
body.go #chr{opacity:1}
.chH{position:absolute;width:260px;height:min(64vh,540px);right:calc(5vw + 340px);bottom:6%;pointer-events:none}
.chA{grid-column:1/-1;height:380px;pointer-events:none}
@media(min-width:1100px){#about .two{grid-template-columns:1fr 1fr 210px}.chA{grid-column:auto;height:auto}}
@media(max-width:1249px){.chH{right:7vw}}
@media(max-width:899px){.chH{position:relative;right:auto;bottom:auto;margin:26px auto 0;width:230px;height:360px}}
.rw{position:relative;width:112px;height:112px;margin:0 auto}
.rw svg{display:block}
.lgo{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;gap:4px}
.lgo img{width:32px;height:32px;animation:skf 3s ease-in-out infinite;filter:drop-shadow(0 4px 8px rgba(0,0,0,.35))}
.lgo.n3 img{width:24px;height:24px;gap:2px}
.lgo.n1 img{width:46px;height:46px}
.rg:hover .lgo img{animation:skh 1s ease-in-out infinite}
.hd{display:grid;grid-template-columns:1fr 280px;gap:20px;align-items:end}
.chX{height:340px;pointer-events:none}
#chW{margin-bottom:-52px}#chS{margin-bottom:-8px}#chE{margin-bottom:-6px}#chC{margin-bottom:-6px}
@media(max-width:899px){.hd{grid-template-columns:1fr}.chX{width:240px;height:300px;margin-left:auto;margin-right:auto}}

@media(min-width:1250px){#hero{padding-right:340px}.hc{left:auto;right:24px}}
@media(min-width:900px){h1{font-size:clamp(2.4rem,5vw,4.4rem);max-width:12ch}.lead{max-width:34ch}}
.hd{display:block}.chX,.chH,.chA{display:none}
@media(min-width:1100px){#about .two{grid-template-columns:1fr 1fr}}
#plane{position:fixed;left:0;top:0;width:100%;height:100%;pointer-events:none;z-index:3}
#allc{display:none}body.pg3 #home{display:none}body.pg3 #allc{display:block}
.apc .meta{font-size:.85rem}.apc code{background:rgba(127,150,255,.15);padding:1px 7px;border-radius:6px;color:var(--tx)}
.cthumb{display:block;width:100%;max-height:210px;object-fit:cover;border-radius:12px;border:1px solid var(--bd);margin:10px 0;transition:.3s}.cthumb:hover{transform:scale(1.02);border-color:var(--c)}
.apc .lnk{color:var(--c);font-weight:700;text-decoration:none}.apc .lnk:hover{text-decoration:underline}
footer .vc{display:inline-flex;align-items:center;gap:8px;margin-left:14px;padding:3px 14px;border:1px solid var(--bd);border-radius:99px;color:var(--t);background:var(--gl)}
footer .vc i{width:7px;height:7px;border-radius:50%;background:var(--t);animation:pl 2s infinite}
</style>
</head>
<body class="ld">
<noscript><style>#ldr{display:none}body.ld{overflow:auto}.hi{opacity:1;transform:none}</style></noscript>
<div id="ldr" role="status" aria-label="Loading portfolio"><div class="lw"><div class="orb"><i></i><i></i><i></i><b>RJ</b></div><svg class="lecg" viewBox="0 0 300 50"><path d="M0 28H92l12-22 14 44 12-36 8 14H300"/></svg><div class="lbar"><u id="lpb"></u></div><div class="lrow"><span id="lt">Starting up…</span><b id="lp">0%</b></div></div></div>
<div id="prog"></div>
<canvas id="bg"></canvas><div class="vig"></div><div class="spot" id="spot"></div>
<button id="top" aria-label="Back to top"><svg viewBox="0 0 24 24"><path d="M12 3c3 3 4 7 3 11H9c-1-4 0-8 3-11z"/><circle cx="12" cy="9" r="1.5"/><path d="M9 14l-3 3v3l3-2M15 14l3 3v3l-3-2M12 17v4"/></svg></button>
<nav>
  <a class="logo" href="#hero"><i><?= e($S['brand_initials']) ?></i><?= e($S['brand_name']) ?></a>
  <ul id="nv"><li><a href="#about">About</a></li><li><a href="#work">Work</a></li><li><a href="#skills">Skills</a></li><li><a href="#journey">Journey</a></li><li><a href="#edu">Education</a></li><?php if ($certs): ?><li><a href="#certs">Certificates</a></li><?php endif; ?><li><a href="#contact">Contact</a></li></ul>
  <div class="nr"><button class="tg" id="tg" aria-label="Switch theme"></button><a class="hire" href="#contact">Hire me</a></div>
</nav>
<main id="home">
<section id="hero">
  <div class="glass hc" id="hc"><div class="hh"><i class="live"></i>My tech stack<em>always learning</em></div><div class="orbit" id="orbit"><div class="core">RJ</div></div><div class="exp"><small>Now exploring</small><div class="tg2"><?php foreach (lines($S['explore_items']) as $x) echo '<i>' . e($x) . '</i>'; ?></div></div></div>
  <div class="cue" aria-hidden="true"></div>
  <span class="pill"><i class="live"></i><?= e($S['hero_badge']) ?></span>
  <h1><?= e($S['hero_title_1']) ?> <span><?= e($S['hero_title_2']) ?></span></h1>
  <p class="lead"><?= e($S['hero_lead']) ?></p>
  <div class="role" id="role"></div>
  <div class="btns"><a class="btn" href="#work">Explore my work</a><a class="btn o" href="#contact">Get in touch</a></div>
  <div class="strip"><?php foreach ([1, 2, 3] as $i): $sx = $S["s{$i}_s"]; ?><div><b data-n="<?= (int)$S["s{$i}_n"] ?>"<?= $sx !== '' ? ' data-s="' . e($sx) . '"' : '' ?>>0</b><span><?= e($S["s{$i}_l"]) ?></span></div><?php endforeach; ?></div>
</section>

<section id="about">
  <h2 class="rv">About</h2>
  <p class="sub rv"><?= e($S['about_sub']) ?></p>
  <div class="two">
    <div class="glass rv tilt"><div class="ph"><div class="phr"></div><img id="me" alt="Portrait of <?= e($S['brand_name']) ?>"<?= $photo ? ' src="' . e($photo) . '"' : '' ?>><span class="b b1">Java</span><span class="b b2">SQL</span><span class="b b3">Docker</span></div><p><?= e($S['about_p1']) ?></p><p><?= e($S['about_p2']) ?></p></div>
    <div class="glass rv tilt"><h3>What I bring</h3><ul class="chk" id="chk"></ul></div>
  </div>
</section>

<section id="work">
  <div class="hd"><div><h2 class="rv">Selected work</h2><p class="sub rv">Tools I’ve built for the stroke registry. Hover a card to enlarge it and pause the row.</p></div></div>
  <div class="mqw"><div class="trk w" id="pg"></div></div>
  <div class="vw rv"><a class="btn" id="va" href="#all-work">View all work <span class="ar">→</span></a></div>
</section>

<section id="skills">
  <div class="hd"><div><h2 class="rv">Skills</h2><p class="sub rv">The stack behind the work, from database to dashboard.</p></div></div>
  <div class="rings" id="rings"></div>
  <div class="mqw"><div class="trk" id="r1"></div></div>
  <div class="mqw" style="margin-top:-10px"><div class="trk s" id="r2"></div></div>
</section>

<section id="journey">
  <h2 class="rv">Journey</h2>
  <div class="tl"><?php foreach ($exp as $r): ?>
    <div class="glass rv"><small><?= e($r['period']) ?></small><h3><?= e($r['title']) ?></h3><p><?= e($r['description']) ?></p></div><?php endforeach; ?>
  </div>
</section>

<section id="edu">
  <div class="hd"><div><h2 class="rv">Education</h2><p class="sub rv"><?= e($S['edu_sub']) ?></p></div></div>
  <div class="edu"><?php foreach ($edu as $r): ?><div class="glass tilt rv"><div class="ic"><?= edu_icon($r['icon']) ?></div><h3><?= e($r['title']) ?></h3><small><?= e($r['period']) ?></small><p><?= e($r['institute']) ?><?= ($r['institute'] !== '' && $r['description'] !== '') ? '<br>' : '' ?><?= e($r['description']) ?></p></div><?php endforeach; ?></div>
</section>

<?php if ($certs): ?>
<section id="certs">
  <div class="hd"><div><h2 class="rv">Certifications</h2><p class="sub rv"><?= e($S['cert_sub']) ?></p></div></div>
  <div class="edu"><?php foreach (array_slice($certs, 0, 6) as $r): ?><div class="glass tilt rv"><div class="ic"><?= edu_icon('cert') ?></div><h3><?= e($r['title']) ?></h3><small><?= e(trim($r['issuer'] . ($r['issuer'] !== '' && $r['issued_on'] !== '' ? ' · ' : '') . $r['issued_on'])) ?></small><?php if ($r['description'] !== ''): ?><p><?= e(mb_strimwidth($r['description'], 0, 110, '…')) ?></p><?php endif; ?></div><?php endforeach; ?></div>
  <div class="vw rv"><a class="btn" id="vc" href="#all-certs">View all certifications (<?= count($certs) ?>) <span class="ar">→</span></a></div>
</section>
<?php endif; ?>
<section id="contact">
  <div class="hd"><div><h2 class="rv">Get in touch</h2><p class="sub rv">Have a project, a question or an idea? I’d love to hear from you.</p></div></div>
  <div class="ct">
    <div class="glass rv"><div class="big">Let’s work together.</div><p style="color:var(--mut);margin-bottom:20px">Have a project, a question or an idea? Send a message and I’ll get back to you.</p><form id="cf" novalidate>
<input type="hidden" id="ct" value="<?= e(contact_token()) ?>"><input type="text" id="cw" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;opacity:0">
<div class="pls" role="radiogroup" aria-label="What is this about?"><label><input type="radio" name="tp" value="New project" checked><span>New project</span></label><label><input type="radio" name="tp" value="Job opportunity"><span>Job opportunity</span></label><label><input type="radio" name="tp" value="Just saying hi"><span>Just saying hi</span></label></div>
<input id="cn" placeholder="Your name" autocomplete="name" aria-label="Your name">
<input id="ce" type="email" placeholder="Your email" autocomplete="email" aria-label="Your email">
<textarea id="cm" rows="4" placeholder="Tell me about your idea" aria-label="Your message"></textarea>
<button class="btn" type="submit">Send message</button>
<p class="fm" id="fm" role="status"></p></form></div>
    <div class="glass rv" id="crow"></div>
  </div>
  <?php if ($hasMap): $bb = ($lng - 0.03) . ',' . ($lat - 0.02) . ',' . ($lng + 0.03) . ',' . ($lat + 0.02); ?><div class="glass map rv z" id="mapc"><div class="mh"><h3>Find me here</h3><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($lat . ',' . $lng)) ?>" target="_blank" rel="noopener">Open in Google Maps</a></div><iframe title="Map showing my location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.openstreetmap.org/export/embed.html?bbox=<?= e(rawurlencode($bb)) ?>&amp;layer=mapnik&amp;marker=<?= e(rawurlencode($lat . ',' . $lng)) ?>"></iframe></div><?php endif; ?>
</section>
</main>
<main id="all">
<section class="ap">
  <button class="btn o bk" data-back>← Back to main page</button>
  <h2>All projects</h2>
  <p class="sub">Everything I’ve built, from registry tools to Java desktop apps. Filter by type.</p>
  <div class="fl" id="fl"><button class="on" data-f="all">All</button><?php foreach (array_keys($cats) as $c) echo '<button data-f="' . e($c) . '">' . e(strlen($c) <= 2 ? strtoupper($c) : ucfirst($c)) . '</button>'; ?></div>
  <div class="apg" id="apg"></div>
  <div class="bkw"><button class="btn bk" data-back>← Back to main page</button></div>
</section>
</main>
<main id="allc">
<section class="ap">
  <button class="btn o bk" data-back>← Back to main page</button>
  <h2>All certifications</h2>
  <p class="sub"><?= count($certs) ?> certification<?= count($certs) === 1 ? '' : 's' ?> completed. <?= e($S['cert_sub']) ?></p>
  <div class="apg"><?php foreach ($certs as $k => $r): $img = safe_upload((string)$r['image']); $cu = safe_url((string)$r['credential_url']); ?>
    <div class="glass apc rv f" style="--c:<?= ['#2dd4bf', '#8b7bff', '#f5b942', '#ff7a90', '#4dabff', '#39e58c'][$k % 6] ?>;--i:<?= $k % 3 ?>">
      <div class="tp"><div class="ic"><?= edu_icon('cert') ?></div><span class="cat"><?= e($r['issued_on']) ?></span></div>
      <h3><?= e($r['title']) ?></h3>
      <?php if ($r['issuer'] !== ''): ?><p><b style="color:var(--tx);font-weight:600">Issued by <?= e($r['issuer']) ?></b></p><?php endif; ?>
      <?php if ($r['description'] !== ''): ?><p><?= e($r['description']) ?></p><?php endif; ?>
      <?php if ($r['credential_id'] !== ''): ?><p class="meta">Credential ID: <code><?= e($r['credential_id']) ?></code></p><?php endif; ?>
      <?php if ($img): ?><a href="<?= e($img) ?>" target="_blank" rel="noopener"><img class="cthumb" src="<?= e($img) ?>" alt="Certificate: <?= e($r['title']) ?>" loading="lazy"></a><?php endif; ?>
      <?php if ($cu): ?><p><a class="lnk" href="<?= e($cu) ?>" target="_blank" rel="noopener">Verify certificate ↗</a></p><?php endif; ?>
    </div><?php endforeach; ?></div>
  <div class="bkw"><button class="btn bk" data-back>← Back to main page</button></div>
</section>
</main>
<footer><?= e($S['footer_text']) ?><?php if ($S['show_counter'] === '1' && $vtotal > 0): ?><span class="vc"><i></i><?= number_format($vtotal) ?> visitor<?= $vtotal === 1 ? '' : 's' ?></span><?php endif; ?></footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script>
const $=s=>document.querySelector(s);
const S=(b)=>`<svg viewBox="0 0 24 24">${b}</svg>`;
const IC={
heart:S('<path class="ecg" d="M2 12h4l2-5 3 10 2-7 1.5 2H22"/>'),
drag:S('<g class="mv"><path d="M5 5l6 14 2-6 6-2z"/></g><rect class="a" x="13" y="3" width="8" height="6" rx="1.5"/>'),
map:S('<circle class="sp" cx="12" cy="12" r="9"/><path class="a" d="M3 12h18M12 3c3 3 3 15 0 18"/>'),
merge:S('<g class="pu"><circle cx="6" cy="6" r="2.5"/><circle cx="6" cy="18" r="2.5"/><circle class="a" cx="18" cy="12" r="2.5"/></g><path d="M8 7c5 0 5 5 8 5M8 17c5 0 5-5 8-5"/>'),
bot:S('<rect x="4" y="8" width="16" height="12" rx="3"/><path class="a" d="M12 4v4"/><circle class="pu" cx="9" cy="14" r="1.3"/><circle class="pu" cx="15" cy="14" r="1.3"/>'),
dash:S('<path d="M4 20V4M4 20h16"/><path class="a mv" d="M8 16v-4M12 16V8M16 16v-6"/>'),
mail:S('<rect x="3" y="5" width="18" height="14" rx="2"/><path class="a" d="M3 7l9 6 9-6"/>'),
pin:S('<path class="mv" d="M12 22s7-6 7-12a7 7 0 10-14 0c0 6 7 12 7 12z"/><circle class="a" cx="12" cy="10" r="2.5"/>'),
gh:S('<path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.9a3.4 3.4 0 00-1-2.6c3.1-.3 6.4-1.5 6.4-7A5.4 5.4 0 0020 4.8 5 5 0 0019.9 1S18.7.7 16 2.5a13.4 13.4 0 00-7 0C6.3.7 5.1 1 5.1 1A5 5 0 005 4.8 5.4 5.4 0 003.5 8.5c0 5.4 3.3 6.6 6.4 7a3.4 3.4 0 00-1 2.6V22"/>'),
in:S('<path d="M16 8a6 6 0 016 6v7h-4v-7a2 2 0 00-4 0v7h-4v-7a6 6 0 016-6zM2 9h4v12H2z"/><circle class="a" cx="4" cy="4" r="2"/>')};
const ck='<svg viewBox="0 0 24 24"><path d="M4 12l5 5L20 6"/></svg>';
$('#chk').innerHTML=<?= $CHK ?>.map(t=>`<li>${ck}${t}</li>`).join('');
Object.assign(IC,{cloud:S('<path d="M7 18a4 4 0 010-8 5 5 0 019.5-1A4 4 0 0117 18z"/><path class="a mv" d="M9 14h6"/>'),ball:S('<circle class="sp" cx="12" cy="12" r="9"/><path class="a" d="M12 3v18M3 12h18"/><circle cx="12" cy="12" r="3"/>')});
const P=<?= $PJ ?>;
const PC=['#2dd4bf','#8b7bff','#f5b942','#ff7a90','#4dabff','#39e58c','#ff9f43','#c77dff'];
const WK=P.map((p,k)=>`<div class="sk wk pj" style="--c:${PC[k]}"><div class="ic">${IC[p[0]]}</div><h3>${p[1]}</h3><p>${p[3]}</p><div class="tags">${p[5].map(x=>`<i>${x}</i>`).join('')}</div></div>`);
$('#pg').innerHTML=[...WK,...WK,...WK,...WK].join('');
const cl=['var(--t)','var(--v)','var(--a)','var(--r)'];
const SK=<?= $SKJ ?>;
const LGN=n=>n>=3?3:n;
$('#rings').innerHTML=SK.top.map((s,i)=>`<div class="glass rg rv"><div class="rw"><svg viewBox="0 0 100 100"><circle class="bgc" cx="50" cy="50" r="46"/><circle class="fg" cx="50" cy="50" r="46" style="stroke:${cl[i%cl.length]};--o:${289*(1-s.p/100)}"/></svg><div class="lgo n${LGN(s.l.length)}">${s.l.map((u,k)=>`<img src="${u}" alt="" style="animation-delay:-${k*.7}s">`).join('')}</div></div><b>${s.p}%</b><span>${s.n}</span></div>`).join('');
if(!SK.top.length)$('#rings').style.display='none';
const C=['#2dd4bf','#8b7bff','#f5b942','#ff7a90','#4dabff','#39e58c','#ff9f43'];
Object.assign(IC,{api:S('<path d="M8 7l-5 5 5 5M16 7l5 5-5 5"/><path class="a mv" d="M14 4l-4 16"/>'),db:S('<ellipse cx="12" cy="5" rx="8" ry="3"/><path class="a" d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>'),shield:S('<path class="pu" d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path class="a" d="M9 12l2 2 4-4"/>'),resp:S('<rect x="3" y="5" width="13" height="10" rx="1.5"/><rect class="a mv" x="14" y="9" width="7" height="11" rx="1.5"/>'),doc:S('<path d="M6 3h8l4 4v14H6z"/><path class="a mv" d="M9 12h6M9 16h6"/>'),spark:S('<g class="sp"><path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5L18 18M18 6l-2.5 2.5M8.5 15.5L6 18"/></g><circle class="a pu" cx="12" cy="12" r="2"/>')});
const mk=(h,n,i)=>`<div class="sk" style="--c:${C[i%C.length]}">${h}<b>${n}</b></div>`;
const r1=SK.logo.map((s,i)=>mk(`<img src="${s.u}" alt="${s.n} logo" width="64" height="64">`,s.n,i));
const r2=SK.icon.map((s,i)=>mk(IC[s.i]||IC.api,s.n,i+2));
const rep=a=>{if(!a.length)return[];let n=Math.max(4,Math.ceil(2600/(a.length*190)));if(n%2)n++;let o=[];for(let k=0;k<n;k++)o=o.concat(a);return o};
$('#r1').innerHTML=rep(r1).join('');$('#r2').innerHTML=rep(r2).join('');
if(!r1.length)$('#r1').parentNode.style.display='none';if(!r2.length)$('#r2').parentNode.style.display='none';
Object.assign(IC,{phone:S('<path class="pu" d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>'),youtube:S('<rect x="2" y="5" width="20" height="14" rx="4"/><path class="a pu" d="M10 9l5 3-5 3z"/>'),instagram:S('<rect x="3" y="3" width="18" height="18" rx="5"/><circle class="a pu" cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6"/>')});
const SITE=<?= $SITEJ ?>;
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const lk=u=>/^https?:\/\//.test(u)?`<a href="${esc(u)}" target="_blank" rel="noopener">${esc(u.replace(/^https?:\/\/(www\.)?/,''))}</a>`:'';
const CR=[['mail',SITE.email?`<a href="mailto:${esc(SITE.email)}">${esc(SITE.email)}</a>`:''],['phone',SITE.phone?`<a href="tel:${esc(SITE.phone.replace(/[^0-9+]/g,''))}">${esc(SITE.phone)}</a>`:''],['youtube',lk(SITE.youtube)],['instagram',lk(SITE.instagram)],['gh',lk(SITE.github)],['in',lk(SITE.linkedin)],['pin',SITE.location?`<span>${esc(SITE.location)}</span>`:'']].filter(r=>r[1]);
$('#crow').innerHTML=CR.map(([i,t])=>`<div class="row"><div class="ic">${IC[i]}</div>${t}</div>`).join('');
/* role typing */
const ph=<?= $ROLES ?>;let p=0,c=0,d=0;
(function k(){const w=ph[p];c+=d?-1:1;$('#role').textContent=w.slice(0,c);let t=d?35:80;if(!d&&c===w.length){d=1;t=1500}else if(d&&!c){d=0;p=(p+1)%ph.length;t=300}setTimeout(k,t)})();
/* reveal, counters */
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('on');io.unobserve(e.target)}}),{threshold:.15});
document.querySelectorAll('.rv').forEach(e=>io.observe(e));
const co=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;const el=e.target,n=+el.dataset.n,s=el.dataset.s||'';let v=0;(function f(){v+=Math.max(1,n/50);if(v>=n)el.textContent=n+s;else{el.textContent=Math.floor(v);requestAnimationFrame(f)}})();co.unobserve(el)}),{threshold:.5});
document.querySelectorAll('[data-n]').forEach(e=>co.observe(e));
/* 3D tilt */
document.querySelectorAll('.tilt').forEach(c=>{c.addEventListener('pointermove',e=>{const r=c.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;c.style.transform=`perspective(800px) rotateY(${x*14}deg) rotateX(${-y*14}deg) translateY(-6px)`});c.addEventListener('pointerleave',()=>c.style.transform='')});
/* active nav */
const links=[...document.querySelectorAll('#nv a')];
const so=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting)links.forEach(a=>a.classList.toggle('on',a.getAttribute('href')==='#'+e.target.id))}),{rootMargin:'-45% 0px -50% 0px'});
document.querySelectorAll('section').forEach(s=>so.observe(s));
/* three.js: data globe network */
let sp=0,mx=0,my=0;
addEventListener('scroll',()=>{sp=scrollY/Math.max(1,document.body.scrollHeight-innerHeight);$('#prog').style.width=sp*100+'%'},{passive:true});
addEventListener('pointermove',e=>{mx=e.clientX/innerWidth-.5;my=e.clientY/innerHeight-.5});
(function(){if(!window.THREE)return;
const r=new THREE.WebGLRenderer({canvas:$('#bg'),antialias:true,alpha:true}),s=new THREE.Scene(),cam=new THREE.PerspectiveCamera(50,1,.1,200);
const R=5,ll=(la,lo)=>{const ph=(90-la)*Math.PI/180,th=(lo+180)*Math.PI/180;return new THREE.Vector3(-R*Math.sin(ph)*Math.cos(th),R*Math.cos(ph),R*Math.sin(ph)*Math.sin(th))};
const tilt=new THREE.Group(),globe=new THREE.Group();tilt.add(globe);s.add(tilt);
const coreM=new THREE.MeshBasicMaterial({color:0x07112a,transparent:true,opacity:.92});tilt.add(new THREE.Mesh(new THREE.SphereGeometry(R*.985,48,48),coreM));
const N=2600,pa=new Float32Array(N*3);for(let i=0;i<N;i++){const y=1-2*(i+.5)/N,rr=Math.sqrt(1-y*y),a=i*2.39996;pa[i*3]=Math.cos(a)*rr*R;pa[i*3+1]=y*R;pa[i*3+2]=Math.sin(a)*rr*R}
const gg=new THREE.BufferGeometry();gg.setAttribute('position',new THREE.BufferAttribute(pa,3));const dotM=new THREE.PointsMaterial({color:0x4d7cff,size:.045,transparent:true,opacity:.75});globe.add(new THREE.Points(gg,dotM));
const cities=[[28.6,77.2],[19.1,72.9],[13.1,80.3],[22.6,88.4],[13,77.6],[12.3,76.6],[17.4,78.5],[26.8,80.9],[23,72.6],[9.9,76.3],[26.1,91.7],[21.1,79.1]];
const hub=ll(12.3,76.6),curves=[],pulses=[];
cities.forEach(([la,lo],i)=>{const p=ll(la,lo);const m=new THREE.Mesh(new THREE.SphereGeometry(.07,12,12),new THREE.MeshBasicMaterial({color:i%2?0xf5b942:0x2dd4bf}));m.position.copy(p);globe.add(m);
const halo=new THREE.Mesh(new THREE.RingGeometry(.1,.13,24),new THREE.MeshBasicMaterial({color:0x2dd4bf,transparent:true,opacity:.6,side:THREE.DoubleSide}));halo.position.copy(p.clone().multiplyScalar(1.01));halo.lookAt(p.clone().multiplyScalar(2));halo.userData.o=i;globe.add(halo);pulses.push(halo);
if(p.distanceTo(hub)>.1){const mid=p.clone().add(hub).multiplyScalar(.5).normalize().multiplyScalar(R*(1.15+p.distanceTo(hub)*.04));const cv=new THREE.QuadraticBezierCurve3(p,mid,hub);curves.push(cv);globe.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(cv.getPoints(40)),new THREE.LineBasicMaterial({color:0x8b7bff,transparent:true,opacity:.5})))}});
const dots=curves.map((c,i)=>{const d=new THREE.Mesh(new THREE.SphereGeometry(.06,8,8),new THREE.MeshBasicMaterial({color:0xffffff}));d.userData={c,o:i/curves.length};globe.add(d);return d});
const ro=[0x2dd4bf,0x8b7bff,0xf5b942].map((c,i)=>{const t=new THREE.Mesh(new THREE.TorusGeometry(R*(1.28+i*.14),.012,6,120),new THREE.MeshBasicMaterial({color:c,transparent:true,opacity:.5}));t.rotation.set(1.2+i*.5,i*.6,0);tilt.add(t);return t});
const sa=new Float32Array(1500);for(let i=0;i<1500;i++)sa[i]=(Math.random()-.5)*120;const sg=new THREE.BufferGeometry();sg.setAttribute('position',new THREE.BufferAttribute(sa,3));const starM=new THREE.PointsMaterial({color:0xaabbee,size:.09,transparent:true,opacity:.6});s.add(new THREE.Points(sg,starM));window.__th=l=>{coreM.color.set(l?0xdbe7ff:0x07112a);dotM.color.set(l?0x3558d8:0x4d7cff);starM.color.set(l?0x7f93c9:0xaabbee);starM.opacity=l?.4:.6};

const f=ll(20,78),base=-Math.atan2(f.x,f.z);tilt.rotation.x=.45;
function rs(){r.setPixelRatio(Math.min(devicePixelRatio,2));r.setSize(innerWidth,innerHeight,false);cam.aspect=innerWidth/innerHeight;cam.updateProjectionMatrix()}rs();addEventListener('resize',rs);
const rm=matchMedia('(prefers-reduced-motion:reduce)').matches;let t=0,gx=0,gz=0,gs=1;
(function loop(){t+=.01;const w=innerWidth>860;
const tx=w?Math.cos(sp*Math.PI*3)*4.6:0,tz=-sp*22+(w?0:-4),ty=w?0:2.6-sp*2;
gx+=(tx-gx)*.05;gz+=(tz-gz)*.05;
tilt.position.set(gx,ty,gz);tilt.scale.setScalar(w?1:.8);
globe.rotation.y=base+sp*Math.PI*2+Math.sin(t*.5)*.25;tilt.rotation.x=.45-sp*.5;tilt.rotation.z=sp*.4;
ro.forEach((o,i)=>o.rotation.z+=.002*(i+1));
pulses.forEach(h=>{const k=(t*.8+h.userData.o*.3)%1;h.scale.setScalar(1+k*2.4);h.material.opacity=.7*(1-k)});
dots.forEach(d=>{const k=(t*.25+d.userData.o)%1;d.position.copy(d.userData.c.getPoint(k))});
cam.position.set(mx*1.6,-my*1.2,16);cam.lookAt(0,0,0);r.render(s,cam);if(!rm)requestAnimationFrame(loop)})()})();
</script>
<script>
(function(){
var g=function(i){return document.getElementById(i)},root=document.documentElement,mq=matchMedia('(prefers-color-scheme:light)'),btn=g('tg');
var sun='<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><g class="ry"><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/></g></svg>',moon='<svg viewBox="0 0 24 24"><path d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/></svg>';
try{var sv=localStorage.getItem('rj-theme');if(sv)root.dataset.theme=sv}catch(e){}
function light(){return root.dataset.theme?root.dataset.theme==='light':mq.matches}
function ap(){var l=light();root.classList.toggle('dk',!l);btn.innerHTML=l?moon:sun;btn.setAttribute('aria-label',l?'Switch to dark theme':'Switch to light theme');if(window.__th)window.__th(l)}
btn.onclick=function(){var l=!light();root.dataset.theme=l?'light':'dark';try{localStorage.setItem('rj-theme',root.dataset.theme)}catch(e){}ap()};
mq.addEventListener&&mq.addEventListener('change',ap);ap();
var svg='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2dd4bf"/><stop offset=".55" stop-color="#8b7bff"/><stop offset="1" stop-color="#ff7a90"/></linearGradient></defs><rect width="200" height="200" fill="url(#g)"/><circle cx="100" cy="80" r="36" fill="#fff" opacity=".92"/><path d="M30 200c0-44 31-70 70-70s70 26 70 70z" fill="#fff" opacity=".92"/><text x="100" y="186" text-anchor="middle" font-family="sans-serif" font-size="12" font-weight="700" fill="#0c1a3a">DEMO PHOTO</text></svg>';
if(!g('me').getAttribute('src'))g('me').src='data:image/svg+xml,'+encodeURIComponent(svg);
})();
</script>
<script>
(function(){
var g=function(i){return document.getElementById(i)},f=g('cf'),m=g('fm');
f.addEventListener('submit',function(e){e.preventDefault();
var n=g('cn'),em=g('ce'),ms=g('cm'),ok=true,bt=f.querySelector('button[type=submit]');
[n,em,ms].forEach(function(x){x.classList.remove('bad')});
if(!n.value.trim()){n.classList.add('bad');ok=false}
if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(em.value.trim())){em.classList.add('bad');ok=false}
if(ms.value.trim().length<5){ms.classList.add('bad');ok=false}
if(!ok){m.className='fm er';m.textContent='Please fill in your name, a valid email and a short message.';return}
var tp=f.querySelector('input[name=tp]:checked').value;
bt.disabled=true;var old=bt.textContent;bt.textContent='Sending…';m.className='fm';m.textContent='';
fetch('api/contact.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({name:n.value.trim(),email:em.value.trim(),topic:tp,message:ms.value.trim(),token:g('ct').value,website:g('cw').value})})
.then(function(r){return r.json()}).then(function(j){bt.disabled=false;bt.textContent=old;if(j.ok){m.className='fm ok';m.textContent=j.msg;f.reset()}else{m.className='fm er';m.textContent=j.msg||'Something went wrong. Please try again.'}})
.catch(function(){bt.disabled=false;bt.textContent=old;m.className='fm er';m.textContent='Network error. Please check your connection and try again.'});
});

var tb=g('top');addEventListener('scroll',function(){tb.classList.toggle('on',scrollY>700)},{passive:true});
tb.onclick=function(){scrollTo({top:0,behavior:'smooth'})};
var sp=g('spot');addEventListener('pointermove',function(e){sp.style.transform='translate('+e.clientX+'px,'+e.clientY+'px)'});
})();
</script>
<script>
(function(){
var b=document.body,L=document.getElementById('ldr'),pb=document.getElementById('lpb'),lp=document.getElementById('lp'),lt=document.getElementById('lt');
var hi=document.querySelectorAll('#hero .pill,#hero h1,#hero .lead,#hero .role,#hero .btns,#hero .strip,#hero .hc');
hi.forEach(function(e,i){e.classList.add('hi');e.style.setProperty('--d',(.15+i*.12)+'s')});
var msgs=['Starting up…','Connecting registry centers…','Rendering the 3D globe…','Polishing the details…','Ready'];
var start=performance.now(),ready=false,p=0,fin=false;
var fonts=document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve();
var win=document.readyState==='complete'?Promise.resolve():new Promise(function(r){addEventListener('load',r)});
Promise.all([fonts,win]).then(function(){var w=Math.max(0,2000-(performance.now()-start));setTimeout(function(){ready=true},w)});
setTimeout(function(){ready=true},9000);
function tick(){
 var cap=ready?100:88;p+=(cap-p)*(ready?.12:.03)+.12;if(p>100)p=100;
 pb.style.width=p+'%';lp.textContent=Math.floor(p)+'%';
 lt.textContent=msgs[p>=99.5?4:Math.min(3,Math.floor(p/28))];
 if(ready&&p>=99.5&&!fin){finish();return}
 requestAnimationFrame(tick)}
function finish(){fin=true;pb.style.width='100%';lp.textContent='100%';
 setTimeout(function(){L.classList.add('out');b.classList.remove('ld');b.classList.add('go');scrollTo(0,0);
  document.querySelectorAll('#hero [data-n]').forEach(function(el){var n=+el.dataset.n,s=el.dataset.s||'',v=0;el.textContent='0';setTimeout(function(){(function f(){v+=Math.max(1,n/60);if(v>=n)el.textContent=n+s;else{el.textContent=Math.floor(v);requestAnimationFrame(f)}})()},900)});
  setTimeout(function(){hi.forEach(function(e){e.classList.remove('hi');e.style.removeProperty('--d')});L.remove()},2600)},350)}
tick();
var hc=document.getElementById('hc');
addEventListener('pointermove',function(e){if(!hc||b.classList.contains('ld')||hc.classList.contains('hi'))return;var x=e.clientX/innerWidth-.5,y=e.clientY/innerHeight-.5;hc.style.transform='perspective(800px) rotateY('+(-x*14)+'deg) rotateX('+(y*12)+'deg)'});
})();
</script>
<script>
(function(){
var q=function(s){return document.querySelectorAll(s)};
var o=document.getElementById('orbit'),nm=[];
function ring(cls,names,R){var d=document.createElement('div');d.className='rng '+cls;names.forEach(function(n,i){var a=360/names.length*i;d.insertAdjacentHTML('beforeend','<span style="transform:rotate('+a+'deg) translateX('+R+'px) rotate('+(-a)+'deg)"><i title="'+n+'"><img src="assets/logos/'+n+'.png" alt="'+n+'" width="24" height="24"></i></span>')});o.appendChild(d)}
ring('',<?= $ORB1 ?>,106);ring('b',<?= $ORB2 ?>,62);
function v(sel,cls){q(sel).forEach(function(e,i){e.classList.add('rv',cls);e.style.setProperty('--i',i)})}
v('#about .two>.glass:nth-child(1)','l');v('#about .two>.glass:nth-child(2)','r');
v('.edu .glass','f');v('.rings .rg','z');v('.tl .glass','l');
v('.ct>.glass:nth-child(1)','l');v('.ct>.glass:nth-child(2)','r');
var dn=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){var t=e.target;setTimeout(function(){t.classList.add('done')},1600);dn.unobserve(t)}})},{threshold:.15});
q('.rv').forEach(function(e){dn.observe(e)});
})();
</script>
<script>
(function(){
var b=document.body,$=function(s){return document.querySelector(s)};
function show(){b.classList.add('pg2');scrollTo(0,0);try{history.replaceState(null,'','#all-work')}catch(e){}}
function hide(sel){b.classList.remove('pg2','pg3');if(sel&&$(sel)){setTimeout(function(){$(sel).scrollIntoView()},30)}else scrollTo(0,0);try{history.replaceState(null,'',location.pathname+location.search)}catch(e){}}
$('#va').addEventListener('click',function(e){e.preventDefault();show()});
function showC(){b.classList.add('pg3');scrollTo(0,0);try{history.replaceState(null,'','#all-certs')}catch(e){}}
var vc=$('#vc');if(vc)vc.addEventListener('click',function(e){e.preventDefault();showC()});
document.querySelectorAll('[data-back]').forEach(function(x){x.addEventListener('click',function(){hide(b.classList.contains('pg3')?'#certs':'#work')})});
document.querySelectorAll('nav a[href^="#"]').forEach(function(a){a.addEventListener('click',function(e){if(b.classList.contains('pg2')||b.classList.contains('pg3')){e.preventDefault();hide(a.getAttribute('href'))}})});
if(location.hash==='#all-work')show();else if(location.hash==='#all-certs'&&$('#vc'))showC();
var g=$('#apg');
g.innerHTML=P.map(function(p,k){return '<div class="glass apc tilt rv f" data-c="'+p[2]+'" style="--c:'+PC[k]+';--i:'+(k%3)+'"><div class="tp"><div class="ic">'+IC[p[0]]+'</div><span class="cat">'+p[2].split(' ').join(' · ')+'</span></div><h3>'+p[1]+'</h3><p><b style="color:var(--tx);font-weight:600">'+p[3]+'</b></p><p>'+p[4]+'</p><div class="tags">'+p[5].map(function(x){return '<i>'+x+'</i>'}).join('')+'</div></div>'}).join('');
g.querySelectorAll('.apc').forEach(function(c){io.observe(c);setTimeout(function(){c.classList.add('done')},2500);c.addEventListener('pointermove',function(e){var r=c.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;c.style.transform='perspective(800px) rotateY('+x*14+'deg) rotateX('+(-y*14)+'deg) translateY(-6px)'});c.addEventListener('pointerleave',function(){c.style.transform=''})});
document.querySelectorAll('#fl button').forEach(function(bt){bt.addEventListener('click',function(){document.querySelectorAll('#fl button').forEach(function(x){x.classList.toggle('on',x===bt)});var f=bt.dataset.f;g.querySelectorAll('.apc').forEach(function(c){var m=f==='all'||c.dataset.c.split(' ').indexOf(f)>-1;c.style.display=m?'':'none';if(m){c.classList.remove('pop');void c.offsetWidth;c.classList.add('pop')}})})});
})();
(function(){
if(!window.THREE||matchMedia('(prefers-reduced-motion:reduce)').matches)return;
const T=THREE,b=document.body,cv=document.createElement('canvas');cv.id='plane';cv.setAttribute('aria-hidden','true');b.appendChild(cv);
const rd=new T.WebGLRenderer({canvas:cv,alpha:true,antialias:true}),sc=new T.Scene();
let W=innerWidth,H=innerHeight;const cam=new T.OrthographicCamera(0,W,H,0,-2000,2000);
const TAU=Math.PI*2,ND=64,IDS=['about','work','skills','journey','edu','certs','contact'],NF=IDS.length;
sc.add(new T.AmbientLight(0xffffff,.5));
const dl=new T.DirectionalLight(0xffffff,.85);dl.position.set(-1.6,1.0,1.6);sc.add(dl);
const rl=new T.DirectionalLight(0x8fe9ff,.4);rl.position.set(1.6,-1,1.2);sc.add(rl);
/* a real folded paper plane: two wings, centre keel, crease lines */
const N=[1.9,0,.05],K=[-1.2,0,-.5],L=[-1.15,1.1,.38],R=[-1.15,-1.1,.38],Tt=[-1.2,0,.05];
const mid=(a,c,u)=>a.map((v,i)=>v+(c[i]-v)*u);
const geo=new T.BufferGeometry();
geo.setAttribute('position',new T.BufferAttribute(new Float32Array([...N,...L,...K, ...N,...K,...R, ...N,...K,...Tt, ...L,...Tt,...K, ...R,...K,...Tt]),3));geo.computeVertexNormals();
const paper=new T.MeshStandardMaterial({color:0xe8edfb,roughness:.92,metalness:0,flatShading:true,side:T.DoubleSide,emissive:0x1b2540,emissiveIntensity:.18});
const lg=new T.BufferGeometry();const cl=[...N,...mid(L,K,.5), ...N,...mid(R,K,.5), ...mid(L,K,.5),...mid(L,Tt,.6), ...mid(R,K,.5),...mid(R,Tt,.6)];
lg.setAttribute('position',new T.BufferAttribute(new Float32Array(cl),3));
const edgeGeo=new T.EdgesGeometry(geo,1);
const lm=new T.LineBasicMaterial({color:0x7d8fb8,transparent:true,opacity:.9}),em=new T.LineBasicMaterial({color:0x5b6c96,transparent:true,opacity:.95});
function shTex(){const c=document.createElement('canvas');c.width=c.height=64;const x=c.getContext('2d'),g=x.createRadialGradient(32,32,2,32,32,31);g.addColorStop(0,'rgba(0,0,0,.55)');g.addColorStop(1,'rgba(0,0,0,0)');x.fillStyle=g;x.fillRect(0,0,64,64);return new T.CanvasTexture(c)}
const sm=new T.MeshBasicMaterial({map:shTex(),transparent:true,depthWrite:false,opacity:.5});
const planes=[0,1].map(()=>{const g=new T.Group();g.add(new T.Mesh(geo,paper));g.add(new T.LineSegments(edgeGeo,em));g.add(new T.LineSegments(lg,lm));g.rotation.order='ZXY';g.visible=false;sc.add(g);
 const s=new T.Mesh(new T.PlaneGeometry(1,1),sm);s.visible=false;s.position.z=-500;sc.add(s);return{g:g,s:s}});
const tp=new Float32Array(NF*(ND+30)*3),tc=new Float32Array(NF*(ND+30)*3),tg=new T.BufferGeometry();tg.setAttribute('position',new T.BufferAttribute(tp,3));tg.setAttribute('color',new T.BufferAttribute(tc,3));
const tm=new T.PointsMaterial({size:3.2,vertexColors:true,transparent:true,opacity:.95,depthWrite:false,blending:T.AdditiveBlending,sizeAttenuation:false});sc.add(new T.Points(tg,tm));
let YC=[],tick=0,light=!document.documentElement.classList.contains('dk');
function resize(){W=innerWidth;H=innerHeight;rd.setPixelRatio(Math.min(devicePixelRatio,2));rd.setSize(W,H,false);cam.right=W;cam.top=H;cam.updateProjectionMatrix()}
function measure(){const a=[];IDS.forEach(id=>{const el=document.getElementById(id);if(!el)return a.push(null);const r=el.getBoundingClientRect();a.push(r.height?r.top+scrollY+52:null)});YC=a}
const prog=(i,sy)=>Math.max(0,Math.min(1,.5+(H*.5-(YC[i]-sy))/(H*.8)));
const dir=i=>i%2?-1:1;
const X=(i,p)=>dir(i)>0?-130+p*(W+260):W+130-p*(W+260);
const Y=(i,p)=>YC[i]+20*Math.sin(p*TAU*1.5+i*1.3)-8*Math.sin(p*Math.PI);
function theme(l){light=l;const bl=l?T.NormalBlending:T.AdditiveBlending;tm.blending=bl;tm.size=l?3.6:3.2;paper.color.set(l?0xf4f6ff:0xe8edfb);paper.emissiveIntensity=l?.04:.18;em.color.set(l?0x4a5a86:0x5b6c96);lm.color.set(l?0x6b7ba6:0x7d8fb8);sm.opacity=l?.38:.5}
{const th0=window.__th;window.__th=l=>{if(th0)th0(l);theme(l)}}
theme(light);resize();measure();addEventListener('resize',()=>{resize();measure()});
function frame(now){
 requestAnimationFrame(frame);const t=now/1000;
 if(b.classList.contains('pg2')||b.classList.contains('pg3')){cv.style.display='none';return}cv.style.display='block';
 if(tick++%90===0)measure();
 const sy=scrollY,sz=Math.max(92,Math.min(W*.1,170));let n=0;
 for(let i=0;i<NF;i++){if(YC[i]==null)continue;const p=prog(i,sy);
  for(let k=0;k<ND;k++){const pk=(k+.5)/ND;if(pk>p)break;const x=X(i,pk),y=Y(i,pk)-sy;if(y<-20||y>H+20||x<-20||x>W+20)continue;
   const a=Math.max(.4,1-(p-pk)/.5),c0=[.18,.83,.75],c1=[.55,.48,1];
   tp[n*3]=x;tp[n*3+1]=H-y;tp[n*3+2]=0;for(let c=0;c<3;c++){const v=c0[c]+(c1[c]-c0[c])*pk;tc[n*3+c]=light?1-(1-v*.62)*a:v*a}n++}
  if(p>.002&&p<.998)for(let k=0;k<28;k++){const pk=p-k*.0045-.012;if(pk<0)break;const x=X(i,pk)+Math.sin(t*5+k*2.1)*3,y=Y(i,pk)-sy+Math.cos(t*4+k*1.7)*4,a=1-k/28;tp[n*3]=x;tp[n*3+1]=H-y;tp[n*3+2]=0;for(let c=0;c<3;c++){const v=c===0?.45:c===1?.95:.9;tc[n*3+c]=light?1-(1-v*.6)*a:v*a}n++}}
 tg.setDrawRange(0,n);tg.attributes.position.needsUpdate=true;tg.attributes.color.needsUpdate=true;
 planes.forEach((o,j)=>{let sel=-1;for(let i=j;i<NF;i+=2){if(YC[i]==null)continue;const p=prog(i,sy);if(p>.002&&p<.998){sel=i;break}}
  if(sel<0){o.g.visible=false;o.s.visible=false;return}
  const p=prog(sel,sy),d=dir(sel),x=X(sel,p),y=Y(sel,p)-sy,e=.01,dx=X(sel,Math.min(1,p+e))-X(sel,Math.max(0,p-e)),dy=Y(sel,Math.min(1,p+e))-Y(sel,Math.max(0,p-e)),bob=Math.sin(t*2.2+j)*3;
  o.g.visible=true;o.g.position.set(x,H-y+bob,0);
  o.g.rotation.set(Math.sin(p*TAU*1.5+sel*1.3)*.5*d+Math.sin(t*1.7)*.05,Math.sin(p*TAU*1.5+sel*1.3+1.2)*.12,Math.atan2(-dy,dx));
  o.g.scale.setScalar(sz/3.1);
  o.s.visible=true;o.s.position.set(x+sz*.12,H-y-sz*.42+bob,-500);o.s.scale.set(sz*.95,sz*.3,1)});
 rd.render(sc,cam)}
requestAnimationFrame(frame);
})();
</script>
</body>
</html>
