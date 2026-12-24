<script setup>
import InputError from '@/Components/InputError.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

defineProps({
    status: { type: String, default: '' },
});

const page = usePage();
const settings = computed(() => page.props.settings || {});
const businessName = computed(() => settings.value.business_name || 'Dua Persada');
const businessTagline = computed(() => settings.value.business_tagline || 'Sayur & Sembako');
const businessLogo = computed(() => {
    const logo = settings.value.business_logo;
    if (!logo) return null;
    if (logo.startsWith('http') || logo.startsWith('/storage/')) return logo;
    return '/storage/' + logo.replace(/^\/+/, '');
});

const showPassword = ref(false);

const form = useForm({
    username: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head :title="`Masuk - ${businessName}`" />

    <main class="dp">
      <div class="panel">
        <section class="brand">
          <div class="identity">
            <div class="logo">
              <img v-if="businessLogo" :src="businessLogo" :alt="businessName" />
              <span v-else>DP</span>
            </div>
            <div><h1>{{ businessName }}</h1><p>{{ businessTagline }}</p></div>
          </div>
          <ul>
            <li>Pencatatan penjualan &amp; paket barang cepat</li>
            <li>Cetak &amp; download nota client (PNG &amp; PDF)</li>
            <li>Laporan omzet, stok &amp; keuntungan akurat</li>
          </ul>
          <svg class="farm" aria-hidden="true" viewBox="0 0 560 360" fill="none">
        <defs>
          <linearGradient id="pasture" x2="0" y2="1">
            <stop stop-color="#629759"/><stop offset="1" stop-color="#0d5041"/>
          </linearGradient>
          <g id="pine">
            <path d="M0 0v-24" stroke="#244f39" stroke-width="4"/>
            <path d="M0-8Q-23-8 0-94Q23-8 0-8" fill="#164e3b"/>
            <path d="M0-8Q-23-8 0-94L-3-31Z" fill="#478054"/>
          </g>
        </defs>
        <circle cx="390" cy="112" r="104" stroke="#ecca83"/>
        <circle cx="390" cy="112" r="82" fill="#ffcb69"/>
        <path fill="#fffdf0" d="M421 84q12-12 29-9q23-34 51-4q27-2 37 13ZM19 78q16-16 36-13q29-32 59 1q22-1 35 12Z"/>
        <path d="M221 52q9-1 13 6q3-10 14-12m8-18q6 0 10 5q3-8 11-8m-8 42q6 0 9 4q3-7 10-8" stroke="#315f47" stroke-width="2.5" stroke-linecap="round"/>
        <path fill="#c3cf95" d="M0 107Q48 84 144 122T301 131Q338 103 400 118T560 88V360H0Z"/>
        <path fill="#83ad79" d="M0 154Q88 109 202 150T377 150Q487 90 560 117V360H0Z"/>
        <path fill="#558965" d="M0 121Q57 119 150 163T312 207Q453 166 560 123V360H0Z"/>
        <path fill="#bdd168" d="M0 158Q142 146 286 199Q442 124 560 158V360H0Z"/>
        <use href="#pine" transform="translate(75 173) scale(.8)"/>
        <use href="#pine" transform="translate(96 172) scale(.57)"/>
        <use href="#pine" transform="translate(450 172) scale(.92)"/>
        <use href="#pine" transform="translate(472 171) scale(.64)"/>
        <path fill="#ffe9b5" d="M315 186v-38l25-22 25 22v38Z"/>
        <path fill="#dfaa61" d="M365 148h61v35h-61Z"/>
        <path fill="#b65332" d="M308 150l32-30h63l30 30h-70l-23-23-25 23Z"/>
        <path fill="#713f2c" d="M308 150l32-30 30 30h-8l-22-22-24 22Z"/>
        <path fill="#234f3e" d="M331 186v-29h16v29Zm45-29h10v12h-10Zm23 0h10v12h-10Z"/>
        <circle cx="340" cy="144" r="5" fill="#864a31"/>
        <path fill="#799d41" d="M0 190Q141 135 350 225L560 186V360H0Z"/>
        <path fill="#e6c862" d="M0 176Q179 167 338 251L0 325Z"/>
        <path fill="url(#pasture)" d="M0 225Q155 226 320 187T560 175V360H0Z"/>
        <path fill="#a7be52" d="M560 179Q400 151 85 325L0 360H560Z"/>
        <path fill="#236545" d="M560 185Q347 187 171 360H0Q325 169 560 185M560 189Q332 225 246 360H361Q391 244 560 189M560 199Q428 265 417 360H560Z"/>
        <path fill="#104f3c" d="M0 198Q193 213 431 360H0Z"/>
        <path fill="#498453" d="M0 209Q197 243 382 360H322Q165 253 0 209M0 227Q164 280 253 360H186Q125 285 0 227M0 250Q72 302 111 360H56Z"/>
        <path fill="#093d34" d="M0 272Q41 267 57 302Q93 286 122 321Q155 311 176 347Q216 340 239 360H0ZM560 233Q509 240 501 286Q459 274 441 321Q396 307 371 360H560Z"/>
        <g stroke="#80a85d" stroke-width="3"><g transform="translate(22 354) scale(1 1)"><path d="M0 0Q8-45 45-98"/><path fill="#80a85d" d="M42-93Q38-118 69-132Q69-101 42-93M26-66Q21-93 6-97Q3-74 26-66M19-50Q38-73 65-62Q46-41 19-50M8-26Q12-48-12-63Q-16-31 8-26M5-14Q23-43 50-32Q40-12 5-14"/></g><g transform="translate(78 369) scale(0.64 0.64)"><path d="M0 0Q8-45 45-98"/><path fill="#80a85d" d="M42-93Q38-118 69-132Q69-101 42-93M26-66Q21-93 6-97Q3-74 26-66M19-50Q38-73 65-62Q46-41 19-50M8-26Q12-48-12-63Q-16-31 8-26M5-14Q23-43 50-32Q40-12 5-14"/></g><g transform="translate(546 340) scale(-1 1)"><path d="M0 0Q8-45 45-98"/><path fill="#80a85d" d="M42-93Q38-118 69-132Q69-101 42-93M26-66Q21-93 6-97Q3-74 26-66M19-50Q38-73 65-62Q46-41 19-50M8-26Q12-48-12-63Q-16-31 8-26M5-14Q23-43 50-32Q40-12 5-14"/></g><g transform="translate(506 363) scale(-0.75 0.75)"><path d="M0 0Q8-45 45-98"/><path fill="#80a85d" d="M42-93Q38-118 69-132Q69-101 42-93M26-66Q21-93 6-97Q3-74 26-66M19-50Q38-73 65-62Q46-41 19-50M8-26Q12-48-12-63Q-16-31 8-26M5-14Q23-43 50-32Q40-12 5-14"/></g><g transform="translate(473 376) scale(-0.5 0.5)"><path d="M0 0Q8-45 45-98"/><path fill="#80a85d" d="M42-93Q38-118 69-132Q69-101 42-93M26-66Q21-93 6-97Q3-74 26-66M19-50Q38-73 65-62Q46-41 19-50M8-26Q12-48-12-63Q-16-31 8-26M5-14Q23-43 50-32Q40-12 5-14"/></g></g></svg>
        </section>
        <section class="entry">
          <div class="content">
            <div class="caption">Sistem Pencatatan Usaha</div>
            <h2>Yuk mulai kelola<br/>usaha <em>lebih rapi</em></h2>
            <p>Masuk untuk melanjutkan ke {{ businessName }}</p>
            <div v-if="status" class="notice" role="status">{{ status }}</div>
            <form @submit.prevent="submit" class="login-form">
                <div>
                    <label for="username">Username</label>
                    <div class="field">
                        <div class="icon">
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <input
                            id="username"
                            v-model="form.username"
                            type="text"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Masukkan username"

                        />
                    </div>
                    <InputError :message="form.errors.username"  />
                </div>

                <div>
                    <label for="password">Password</label>
                    <div class="field">
                        <div class="icon">
                            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <input
                            id="password"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan password"

                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="eye"
                            :aria-label="showPassword ? 'Sembunyikan password' : 'Lihat password'"
                        >
                            <svg v-if="!showPassword" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg v-else fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                    <InputError :message="form.errors.password"  />
                </div>

                <div class="options">
                    <label >
                        <input
                            v-model="form.remember"
                            type="checkbox"

                        />
                        <span >Ingat saya</span>
                    </label>
                    <span class="access">Akses Internal</span>
                </div>

                <button
                    type="submit"
                    :disabled="form.processing"
                    class="enter"
                >
                    <span>{{ form.processing ? 'Memproses...' : 'Masuk' }}</span>
                    <svg
                        v-if="!form.processing"

                       fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </button>
            </form>
          </div>
        </section>
      </div>
      <footer>&copy; {{ new Date().getFullYear() }} {{ businessName }} &nbsp; · &nbsp; {{ businessTagline }}<span class="credit"> &nbsp; · &nbsp; <a href="https://rundev.id" target="_blank" rel="noopener noreferrer">RunDev Indonesia</a></span></footer>
    </main>
</template>

<style scoped>
.dp,.dp *{box-sizing:border-box}
.dp{
  min-height:100vh;min-height:100svh;display:flex;flex-direction:column;
  align-items:center;justify-content:center;padding:54px 4vw 18px;
  font:15px/1.5 "Inter","Segoe UI",Arial,sans-serif;color:#153e32;
  background:radial-gradient(ellipse at top left,#dce9db,transparent 60%),#f5f5ec;
}
.panel{
  width:100%;max-width:1090px;display:grid;grid-template-columns:49% 51%;
  padding:10px;background:white;border-radius:34px;
  box-shadow:0 30px 75px -28px #193c3238,0 3px 12px #143d3007;
}
.brand{
  display:flex;flex-direction:column;background:linear-gradient(165deg,#e4efde,#fff3ce 65%);
  overflow:hidden;border-radius:25px;min-width:0;
}
.identity{display:flex;align-items:center;gap:16px;margin:48px 9% 0;overflow-wrap:anywhere}
.logo{
  flex:none;display:grid;place-items:center;width:62px;height:62px;background:#104d39;
  color:#ffedb1;font:bold 26px Georgia,serif;letter-spacing:-2px;border-radius:19px;
}
.logo img{width:100%;height:62px;object-fit:contain;background:white;border-radius:inherit;padding:5px}
.dp h1,.dp h2,.dp p{margin:0}
.dp h1{font-size:29px;letter-spacing:-1.3px;line-height:1.2;font-weight:750}
.identity p{color:#48674e;margin-top:3px}
.brand ul{padding:0;list-style:none;margin:35px 9% 14px;font-size:14px;color:#284f3e}
.brand li{display:flex;align-items:center;gap:11px;margin-bottom:12px}
.brand li:before{content:"✓";display:grid;place-items:center;flex:none;width:20px;height:20px;border-radius:100%;background:#176146;color:#fff6cc;font:bold 12px Arial}
.farm{display:block;width:100%;height:auto;margin-top:auto;margin-bottom:-1px}
.entry{display:grid;place-items:center;padding:54px 12%;min-width:0}
.content{width:100%;min-width:0;overflow-wrap:anywhere}
.caption{display:flex;align-items:center;gap:11px;font-size:11px;font-weight:700;letter-spacing:1.8px;text-transform:uppercase;color:#20684c}
.caption:before{content:"";width:30px;height:2px;background:#c49642}
.dp h2{font-size:clamp(35px,3.65vw,46px);line-height:1.09;font-weight:700;letter-spacing:-.055em;margin:20px 0 12px;color:#102f26}
.dp em{font:italic 1.1em/1 Georgia,"Times New Roman",serif;color:#19704e;letter-spacing:-.045em}
.content>p{color:#65746e;font-size:14px}
.notice{margin-top:16px;background:#eaf5ec;padding:12px;border-radius:10px}
.login-form{display:grid;gap:19px;margin-top:32px}
.login-form label{display:block;font-size:14px;font-weight:600;margin-bottom:7px}
.field,.options,.options label,.enter,.eye{display:flex;align-items:center}
.field{border:1px solid #d5dfd9;border-radius:13px;color:#71867c;padding:0 15px;gap:12px;transition:.2s}
.field:focus-within{border-color:#217555;box-shadow:0 0 0 4px #21855b15;color:#176146}
.field input,.dp button{font:inherit;background:none;border:none;padding:0;color:inherit}
.field input{width:100%;min-width:0;height:52px;color:#16372d;outline:none;box-shadow:none}
.field input::placeholder{font-size:14px;color:#798780}
.dp button{cursor:pointer}
.dp button:focus-visible{outline:3px solid #bf8b34;outline-offset:3px}
.dp form svg{display:block;width:21px;height:21px}
.dp .eye{padding:10px;margin-right:-10px}
.options{justify-content:space-between;font-size:13px;color:#52685d}
.options label{gap:9px;font-size:inherit;font-weight:500;cursor:pointer;margin:0}
.options input{width:17px;height:17px;margin:0;accent-color:#13583f;color:#13583f;border-radius:5px}
.access{display:flex;align-items:center;gap:7px}
.access:before{content:"";width:6px;height:6px;background:#39835b;border-radius:100%}
.dp .enter{
  margin-top:7px;justify-content:center;gap:12px;background:#10553e;color:white;font-weight:650;
  height:54px;border-radius:13px;box-shadow:0 9px 20px -9px #124f3b77;transition:.2s;
}
.dp .enter:hover{background:#0c412f}
.dp .enter:disabled{opacity:.65;cursor:wait}
.dp footer{margin-top:20px;font-size:12px;color:#567064;text-align:center}
@media(max-width:900px){
  .dp{
    padding:20px 16px;
    justify-content:center;
    align-items:center;
    background:radial-gradient(ellipse at top left,#dce9db,transparent 60%),#f5f5ec;
  }
  .panel{
    width:100%;
    max-width:440px;
    min-height:0;
    display:block;
    border-radius:26px;
    padding:8px;
    box-shadow:0 24px 60px -24px #193c3235,0 3px 12px #143d3008;
  }
  .brand{
    position:relative;
    border-radius:20px;
    min-height:128px;
    justify-content:center;
  }
  .identity{
    margin:26px 32% 24px 20px;
    gap:12px;
    position:relative;
    z-index:1;
  }
  .dp h1{font-size:21px;letter-spacing:-0.8px}
  .identity p{font-size:13px}
  .logo,.logo img{width:46px;height:46px;border-radius:14px;font-size:20px}
  .brand ul{display:none}
  .farm{
    position:absolute;
    right:-5%;
    bottom:-2px;
    width:58%;
    max-width:240px;
    mask-image:linear-gradient(90deg,transparent,#000 50%);
  }
  .entry{
    padding:26px 18px 22px;
  }
  .caption{font-size:10px;letter-spacing:1.3px}
  .dp h2{margin:12px 0 8px;font-size:clamp(26px,7.5vw,34px);line-height:1.12}
  .content>p{font-size:13.5px}
  .login-form{margin-top:22px;gap:15px}
  .field{border-radius:13px}
  .field input{font-size:16px;height:48px}
  .dp .enter{height:50px;border-radius:13px;margin-top:4px}
  .dp footer{
    margin-top:16px;
    padding:0;
    font-size:11.5px;
    color:#567064;
  }
}
.dp .credit{opacity:.55;font-size:10.5px;letter-spacing:.2px}.dp .credit a{color:inherit;text-decoration:none;transition:.2s}.dp .credit a:hover{opacity:1;text-decoration:underline;color:#176146}
</style>
