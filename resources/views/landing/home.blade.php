@extends('landing.layout')
@section('title', $hospital.' — '.__('Multi-Specialty Hospital'))
@section('body')
@php $lang = app()->getLocale(); @endphp

<nav class="nav" id="nav">
 <div class="nav-in">
  <a class="brand" href="{{ route('landing.home') }}">
   <span class="brand-ic">✚</span>
   <span><b>{{ $hospital }}</b><small>{{ __('Healthcare · Excellence') }}</small></span>
  </a>
  <div class="nav-links" id="navLinks">
   <a href="#services">{{ __('Services') }}</a>
   <a href="#tower">{{ __('3D Hospital') }}</a>
   <a href="#body3d">{{ __('Human Body') }}</a>
   <a href="#doctors">{{ __('Doctors') }}</a>
   <a href="#book">{{ __('Book Appointment') }}</a>
   <a href="{{ route('status.index') }}">{{ __('Service Status') }}</a>
   <a href="{{ route('portal.login') }}">{{ __('Patient Portal') }}</a>
  </div>
  <div class="nav-cta">
   <div class="lang-switch">
    <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}" class="{{ $lang === 'en' ? 'on' : '' }}">EN</a>
    <a href="{{ request()->fullUrlWithQuery(['lang' => 'bn']) }}" class="{{ $lang === 'bn' ? 'on' : '' }}">বাং</a>
   </div>
   <a class="btn btn-o" href="{{ route('portal.login') }}" style="padding:9px 18px;font-size:13px">{{ __('Patient Login') }}</a>
   <a class="btn btn-p" href="#book" style="padding:9px 18px;font-size:13px">{{ __('Book Now') }}</a>
   <button class="burger" onclick="document.getElementById('navLinks').classList.toggle('open')" aria-label="Menu">☰</button>
  </div>
 </div>
</nav>

{{-- ============ HERO + 3D TOWER ============ --}}
<header class="hero" id="top">
 <div class="wrap hero-grid">
  <div>
   <span class="sec-tag" style="background:rgba(255,255,255,.14);color:#a7f3d0">✚ {{ __('Multi-Specialty Care') }}</span>
   <h1>{{ __('Healing Hands,') }}<br><em>{{ __('Advanced Technology,') }}</em><br>{{ __('One Caring Family.') }}</h1>
   <p>{{ __('From emergency rescue to advanced diagnostics and modern surgery — every specialty under one intelligent roof, powered by a fully digital hospital information system.') }}</p>
   <div class="hero-cta">
    <a class="btn btn-p" href="#book">📅 {{ __('Book Appointment') }}</a>
    <a class="btn btn-ghost" href="#services">{{ __('Explore Services') }} ↓</a>
   </div>
   <div class="hero-stats">
    <div class="hstat"><b>{{ $doctors->count() }}</b><span>{{ __('Specialist Doctors') }}</span></div>
    <div class="hstat"><b>24/7</b><span>{{ __('Emergency & Pharmacy') }}</span></div>
    <div class="hstat"><b>10</b><span>{{ __('Service Floors') }}</span></div>
    <div class="hstat"><b>100%</b><span>{{ __('Digital Records') }}</span></div>
   </div>
  </div>
  <div class="hero-3d" id="towerStage">
   <span class="floor-hint">🖱 {{ __('Drag to rotate · Scroll to zoom · Click a floor') }}</span>
   <div class="floor-panel" id="floorPanel">
    <div class="fp-title" id="fpTitle">{{ __('Select a floor') }}</div>
    <div class="fp-services" id="fpServices"></div>
   </div>
  </div>
 </div>
</header>

{{-- ============ SERVICES ============ --}}
<section id="services" style="background:#fff">
 <div class="wrap">
  <span class="sec-tag">{{ __('What We Offer') }}</span>
  <h2 class="sec">{{ __('Every Specialty. One Destination.') }}</h2>
  <p class="sub">{{ __('Color-coded modules — tap any card to see which floor it lives on in the tower.') }}</p>
  <div class="svc-grid">
   @php
   $services = [
    ['🚑', 'Emergency & Trauma', '#dc2626', '24/7 triage, resuscitation & trauma care', 'Ground'],
    ['🩺', 'OPD Consultation', '#0f766e', 'General & specialist outpatient care', '1–2'],
    ['🔪', 'Surgery & OT', '#7c3aed', 'Modern operation theaters & anesthesia', '3'],
    ['👶', 'Maternity & NICU', '#db2777', 'Delivery suite, labor care & neonatal ICU', '4'],
    ['🧪', 'Laboratory', '#0891b2', 'Pathology, hematology & blood bank', '6'],
    ['🩻', 'Radiology', '#4f46e5', 'X-Ray, CT, MRI, Ultrasound & PACS', '7'],
    ['💊', 'Pharmacy', '#059669', 'Retail, inpatient & 24/7 emergency pharmacy', 'Ground'],
    ['❤️', 'Cardiology', '#ea580c', 'ECG, echo, stress testing & cath lab', '5'],
    ['🛏️', 'ICU & Critical Care', '#b91c1c', 'ICU/CCU, HDU, dialysis & isolation', '8'],
    ['🏥', 'IPD Wards', '#2563eb', 'General, semi-private & private rooms', '9'],
    ['📹', 'Telehealth', '#9333ea', 'Video consults & remote follow-ups', '1'],
    ['💉', 'Vaccination', '#65a30d', 'Immunization & preventive health packages', '4'],
   ];
   @endphp
   @foreach($services as [$ic,$name,$color,$desc,$floor])
   <a class="svc reveal" href="#tower" data-floor="{{ $floor }}" style="background:linear-gradient(135deg,{{ $color }},{{ $color }}dd)">
    <span class="ic">{{ $ic }}</span>
    <h3>{{ __($name) }}</h3>
    <p>{{ __($desc) }}</p>
    <span style="position:relative;z-index:1;font-size:11px;opacity:.8">📍 {{ __('Floor') }} {{ $floor }}</span>
    <span class="go">→</span>
   </a>
   @endforeach
  </div>
 </div>
</section>

{{-- ============ 3D HUMAN BODY ============ --}}
<section id="body3d" style="background:linear-gradient(180deg,#042f2e,#0f172a);color:#fff">
 <div class="wrap">
  <span class="sec-tag violet">{{ __('Interactive Anatomy') }}</span>
  <h2 class="sec" style="color:#fff">{{ __('Explore the Human Body in 3D') }}</h2>
  <p class="sub" style="color:#94a3b8">{{ __('Drag to rotate, scroll to zoom, and click any organ to see what it does.') }}</p>
  <div class="body-wrap">
   <div class="body-stage" id="bodyStage">
    <span class="organism-note">🧬 {{ __('Click an organ · drag to spin') }}</span>
   </div>
   <div class="organ-card">
    <div class="oc-tag" id="ocTag">{{ __('Organ') }}</div>
    <h3 id="ocName">{{ __('Heart') }}</h3>
    <p id="ocDesc"></p>
    <div class="work" id="ocWork"></div>
    <div class="organ-list" id="organList"></div>
   </div>
  </div>
 </div>
</section>

{{-- ============ DOCTORS ============ --}}
<section id="doctors" style="background:#fff">
 <div class="wrap">
  <span class="sec-tag">{{ __('Our Specialists') }}</span>
  <h2 class="sec">{{ __('Meet Our Doctors') }}</h2>
  <p class="sub">{{ __('Book a consultation with our active specialists.') }}</p>
  <div class="doc-grid">
   @forelse($doctors as $d)
   <div class="doc reveal">
    <div class="av">{{ strtoupper(substr($d->name,0,1)) }}</div>
    <h3>Dr. {{ $d->name }}</h3>
    <div class="sp">{{ $d->specialization ?: ($d->department?->name ?? __('General')) }}</div>
    <div class="fee">{{ __('Consultation') }}: <b>Tk {{ number_format($d->consultation_fee ?? 0) }}</b></div>
    <a class="btn btn-p" href="#book" data-pick-doctor="{{ $d->id }}">{{ __('Book Appointment') }}</a>
   </div>
   @empty
   <p style="color:#64748b">{{ __('Doctor profiles coming soon.') }}</p>
   @endforelse
  </div>
 </div>
</section>

{{-- ============ BOOK APPOINTMENT ============ --}}
<section id="book" style="background:#f8fafc">
 <div class="wrap">
  <div class="book-wrap">
   <div>
    <span class="sec-tag">{{ __('Appointments') }}</span>
    <h2 class="sec">{{ __('Book Your Visit in 3 Steps') }}</h2>
    <p class="sub">{{ __('Pick a doctor, choose a slot, tell us who you are — done. You will get a token for same-day OPD visits.') }}</p>
    <div style="background:#fff;border:1px solid var(--line);border-radius:18px;padding:24px">
     <h4 style="margin-bottom:12px;font-size:15px">{{ __('Why book online?') }}</h4>
     <ul style="list-style:none;display:grid;gap:10px;font-size:13.5px;color:#475569">
      <li>⚡ {{ __('Skip the registration queue — token reserved instantly') }}</li>
      <li>📲 {{ __('SMS confirmation with your UHID & token number') }}</li>
      <li>🗓️ {{ __('Same-day OPD token auto-created for today\'s bookings') }}</li>
      <li>🔒 {{ __('Your visit syncs to the live OPD queue board') }}</li>
     </ul>
     <div style="margin-top:18px;padding:14px;background:#f0fdfa;border-radius:12px;font-size:12.5px;color:#0f766e">
      💡 {{ __('Already registered?') }} <a href="{{ route('portal.login') }}" style="font-weight:700">{{ __('Sign in to the Patient Portal') }}</a> {{ __('to manage or cancel bookings.') }}
     </div>
    </div>
   </div>
   <div class="book-card">
    @if(session('booking_success'))
     <div class="ok-box">
      <b>✅ {{ __('Appointment Confirmed!') }}</b>
      {{ __('Dear :name, your appointment (UHID: :uhid) with Dr. :doctor is booked for :date.', ['name' => session('booking_success')['name'], 'uhid' => session('booking_success')['uhid'], 'doctor' => session('booking_success')['doctor'], 'date' => session('booking_success')['date']]) }}@if(session('booking_success')['time']) {{ __('at :time', ['time' => session('booking_success')['time']]) }}@endif.
      {{ __('Please arrive 15 minutes early with your UHID.') }}
     </div>
    @endif
    @if($errors->any())<div class="errs">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>@endif

    <div class="book-steps">
     <div class="bstep on" data-step-label="1">① {{ __('Doctor') }}</div>
     <div class="bstep" data-step-label="2">② {{ __('Schedule') }}</div>
     <div class="bstep" data-step-label="3">③ {{ __('Your Details') }}</div>
    </div>

    <form method="POST" action="{{ route('landing.book') }}" id="bookForm">@csrf
     {{-- STEP 1: doctor --}}
     <div data-step="1">
      <div class="pick-grid">
       @foreach($doctors as $d)
       <div class="pick" data-pick="doctor" data-value="{{ $d->id }}" data-dept="{{ $d->department_id }}">
        <b>Dr. {{ $d->name }}</b>
        <span>{{ $d->specialization ?: ($d->department?->name ?? __('General')) }}</span>
        <span style="display:block;color:var(--teal);font-weight:700">Tk {{ number_format($d->consultation_fee ?? 0) }}</span>
       </div>
       @endforeach
      </div>
      <input type="hidden" name="doctor_id" id="fDoctor" required>
      <input type="hidden" name="department_id" id="fDept">
     </div>

     {{-- STEP 2: schedule --}}
     <div data-step="2" class="hidden">
      <div class="form-grid">
       <div class="field"><label>{{ __('Preferred Date') }} *</label><input type="date" name="appointment_date" id="fDate" min="{{ today()->toDateString() }}" value="{{ old('appointment_date', today()->toDateString()) }}" required></div>
       <div class="field"><label>{{ __('Time') }}</label><input type="time" name="time" id="fTime" value="{{ old('time','10:00') }}"></div>
      </div>
      <div class="field"><label>{{ __('Visit Type') }} *</label>
       <select name="type" id="fType">
        <option value="consultation" @selected(old('type')!=='follow_up'&&old('type')!=='teleconsult')>{{ __('Consultation') }}</option>
        <option value="follow_up" @selected(old('type')==='follow_up')>{{ __('Follow-up') }}</option>
        <option value="teleconsult" @selected(old('type')==='teleconsult')>{{ __('Tele-consult') }}</option>
       </select></div>
     </div>

     {{-- STEP 3: details --}}
     <div data-step="3" class="hidden">
      <div class="form-grid">
       <div class="field"><label>{{ __('Full Name') }} *</label><input type="text" name="full_name" value="{{ old('full_name') }}" required placeholder="{{ __('e.g. Rahat Anwar') }}"></div>
       <div class="field"><label>{{ __('Phone') }} *</label><input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="01XXXXXXXXX"></div>
       <div class="field"><label>{{ __('Gender') }} *</label>
        <select name="gender">
         <option value="">{{ __('Select…') }}</option>
         <option value="male" @selected(old('gender')==='male')>{{ __('Male') }}</option>
         <option value="female" @selected(old('gender')==='female')>{{ __('Female') }}</option>
         <option value="other" @selected(old('gender')==='other')>{{ __('Other') }}</option>
        </select></div>
       <div class="field"><label>{{ __('Date of Birth') }}</label><input type="date" name="dob" value="{{ old('dob') }}" max="{{ today()->toDateString() }}"></div>
      </div>
      <div class="field"><label>{{ __('Notes (optional)') }}</label><textarea name="notes" rows="2" placeholder="{{ __('Symptoms or reason for visit…') }}">{{ old('notes') }}</textarea></div>
     </div>

     <div class="nav-btns">
      <button type="button" class="btn btn-o hidden" id="prevStep">← {{ __('Back') }}</button>
      <button type="button" class="btn btn-p" id="nextStep">{{ __('Continue') }} →</button>
      <button type="submit" class="btn btn-p hidden" id="submitBook">✅ {{ __('Confirm Booking') }}</button>
     </div>
    </form>
   </div>
  </div>
 </div>
</section>

{{-- ============ FLOOR DIRECTORY ============ --}}
<section id="tower" style="background:#fff">
 <div class="wrap">
  <span class="sec-tag">{{ __('Inside the Tower') }}</span>
  <h2 class="sec">{{ __('10 Floors of Care — Explore the Building') }}</h2>
  <p class="sub">{{ __('The 3D tower above is live — click any floor card to highlight it in the model.') }}</p>
  <div class="floor-dir" id="floorDir">
   @foreach($floors as $f)
   <div class="fcard reveal" data-floor-index="{{ $loop->index }}">
    <span class="lv">{{ __('Floor') }} {{ $f['level'] }}</span>
    <h4>{{ $f['title'] }}</h4>
    <ul>@foreach($f['services'] as $s)<li>{{ $s }}</li>@endforeach</ul>
   </div>
   @endforeach
  </div>
 </div>
</section>

{{-- ============ CONTACT ============ --}}
<section style="background:#f8fafc">
 <div class="wrap">
  <div class="contact-strip reveal">
   <div>
    <h2>{{ __('Ready when you are —') }}<br>{{ __('24 hours a day, 7 days a week.') }}</h2>
    <p>{{ __('Emergency? Call our ambulance hotline. Routine visit? Book online and skip the queue.') }}</p>
    <div style="display:flex;gap:12px;flex-wrap:wrap">
     <a class="btn btn-ghost" href="tel:{{ preg_replace('/\s/','',$phone) ?: '16263' }}">📞 {{ __('Call Emergency') }}</a>
     <a class="btn btn-ghost" href="{{ route('portal.login') }}">{{ __('Patient Portal') }} →</a>
    </div>
   </div>
   <div class="cinfo">
    <div><span class="ci">📍</span><span>{{ $address ?: __('Rahat Anwar Hospital, Bangladesh') }}</span></div>
    <div><span class="ci">📞</span><span>{{ $phone ?: '—' }}</span></div>
    <div><span class="ci">✉️</span><span>{{ $email ?: '—' }}</span></div>
    <div><span class="ci">🕐</span><span>{{ __('OPD 8:00 AM – 8:00 PM · ER & Pharmacy 24/7') }}</span></div>
   </div>
  </div>
 </div>
</section>

<footer>
 <div class="wrap">
  <div class="foot-grid">
   <div>
    <h5>✚ {{ $hospital }}</h5>
    <p style="max-width:320px">{{ __('A digital-first, multi-specialty hospital serving the community with compassionate, technology-driven care.') }}</p>
   </div>
   <div>
    <h5>{{ __('Quick Links') }}</h5>
    <a href="#services">{{ __('Services') }}</a><a href="#doctors">{{ __('Doctors') }}</a><a href="#book">{{ __('Book Appointment') }}</a>
    <a href="{{ route('portal.login') }}">{{ __('Patient Portal') }}</a><a href="{{ route('status.index') }}">{{ __('Service Status') }}</a>
    @foreach($pages as $p)<a href="{{ url('/site/page/'.$p->slug) }}">{{ $p->title }}</a>@endforeach
   </div>
   <div>
    <h5>{{ __('Contact') }}</h5>
    <a href="tel:{{ preg_replace('/\s/','',$phone) ?: '#' }}">📞 {{ $phone ?: '—' }}</a>
    <a href="mailto:{{ $email ?: '#' }}">✉️ {{ $email ?: '—' }}</a>
    <a href="#">📍 {{ $address ?: '—' }}</a>
   </div>
  </div>
  <div class="foot-bot">© {{ date('Y') }} {{ $hospital }} · {{ __('All rights reserved · Powered by Hospital Management System') }}</div>
 </div>
</footer>

<script>
window.LANDING = {
 lang: @json($lang),
 floors: @json($floors),
 bookUrl: @json(route('landing.book')),
};
window.addEventListener('DOMContentLoaded', () => {
 // reveal on scroll
 const io = new IntersectionObserver(es => es.forEach(e => e.isIntersecting && e.target.classList.add('in')), {threshold:.12});
 document.querySelectorAll('.reveal').forEach(el => io.observe(el));

 // nav shrink + burger close
 const nl = document.getElementById('navLinks');
 nl.querySelectorAll('a').forEach(a => a.addEventListener('click', () => nl.classList.remove('open')));

 // service cards → jump to tower floor
 document.querySelectorAll('.svc[data-floor]').forEach(c => c.addEventListener('click', e => {
  const label = c.dataset.floor;
  const idx = window.LANDING.floors.findIndex(f => label.includes(f.level) || label.split(/[–,]/).map(s=>s.trim()).includes(f.level));
  if (idx >= 0 && window.selectTowerFloor) window.selectTowerFloor(idx);
 }));

 // floor directory cards → highlight in 3D
 document.querySelectorAll('.fcard').forEach(c => c.addEventListener('click', () => {
  document.querySelectorAll('.fcard').forEach(x => x.classList.remove('on'));
  c.classList.add('on');
  if (window.selectTowerFloor) window.selectTowerFloor(+c.dataset.floorIndex);
  document.getElementById('towerStage').scrollIntoView({behavior:'smooth', block:'center'});
 }));

 // doctor book buttons → preselect in stepper
 document.querySelectorAll('[data-pick-doctor]').forEach(a => a.addEventListener('click', () => {
  const id = a.dataset.pickDoctor;
  setTimeout(() => {
   const pick = document.querySelector(`.pick[data-value="${id}"]`);
   if (pick) pick.click();
  }, 350);
 }));
});
</script>
@endsection
