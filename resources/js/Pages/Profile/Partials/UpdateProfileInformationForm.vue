<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const user = usePage().props.auth.user;
const avatarPreview = ref(user.avatar_url || null);

const form = useForm({
    _method: 'PATCH',
    name: user.name,
    username: user.username,
    avatar: null,
    remove_avatar: false,
});

const onAvatarChange = (e) => {
    const file = e.target.files[0];
    if (!file) return;
    form.avatar = file;
    form.remove_avatar = false;
    avatarPreview.value = URL.createObjectURL(file);
};

const clearAvatar = () => {
    form.avatar = null;
    form.remove_avatar = true;
    avatarPreview.value = null;
};

const submit = () => {
    form.post(route('profile.update'), {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-bold text-slate-800">Informasi Profil & Foto Akun</h2>
            <p class="mt-1 text-sm text-slate-500">Perbarui nama tampilan, username login, serta foto profil Anda.</p>
        </header>

        <form @submit.prevent="submit" class="mt-6 space-y-5">
            <div class="flex items-center gap-4">
                <div class="w-20 h-20 rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 flex items-center justify-center overflow-hidden shrink-0">
                    <img v-if="avatarPreview" :src="avatarPreview" alt="Foto Profil" class="w-full h-full object-cover" />
                    <span v-else class="text-2xl font-bold text-emerald-700">
                        {{ form.name?.charAt(0)?.toUpperCase() || 'U' }}
                    </span>
                </div>
                <div class="space-y-1.5">
                    <div class="flex flex-wrap gap-2">
                        <label class="cursor-pointer px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold rounded-xl">
                            <span>Ganti Foto Profil</span>
                            <input type="file" accept="image/png,image/jpeg,image/webp" class="hidden" @change="onAvatarChange" />
                        </label>
                        <button v-if="avatarPreview" type="button" @click="clearAvatar" class="px-3 py-2 bg-red-50 text-red-600 text-xs font-semibold rounded-xl hover:bg-red-100">
                            Hapus Foto
                        </button>
                    </div>
                    <p class="text-xs text-slate-400">JPG, PNG, atau WebP maksimal 2 MB.</p>
                    <InputError :message="form.errors.avatar" />
                </div>
            </div>

            <div>
                <InputLabel for="name" value="Nama Lengkap" />
                <TextInput id="name" type="text" class="mt-1 block w-full" v-model="form.name" required />
                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="username" value="Username Login" />
                <TextInput id="username" type="text" class="mt-1 block w-full" v-model="form.username" required />
                <InputError class="mt-2" :message="form.errors.username" />
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Simpan Profil</PrimaryButton>
                <Transition enter-active-class="transition ease-in-out" enter-from-class="opacity-0" leave-active-class="transition ease-in-out" leave-to-class="opacity-0">
                    <p v-if="form.recentlySuccessful" class="text-sm text-emerald-600 font-medium">Tersimpan.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
