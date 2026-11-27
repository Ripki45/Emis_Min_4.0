<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { CheckCircle2, KeyRound } from '@lucide/vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { request as forgotPasswordRoute } from '@/routes/password';
import { edit } from '@/routes/user-password';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Ubah Sandi',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Ubah Sandi" />

    <h1 class="sr-only">Ubah Sandi</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Ubah kata sandi"
            description="Gunakan kata sandi yang panjang dan unik untuk menjaga keamanan akun EMIS Anda"
        />

        <Form
            v-bind="SecurityController.update.form()"
            :options="{
                preserveScroll: true,
            }"
            reset-on-success
            :reset-on-error="[
                'password',
                'password_confirmation',
                'current_password',
            ]"
            class="space-y-5"
            v-slot="{ errors, processing, recentlySuccessful }"
        >
            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="current_password">Kata sandi saat ini</Label>
                    <TextLink
                        :href="forgotPasswordRoute()"
                        class="text-xs text-muted-foreground"
                    >
                        Lupa kata sandi?
                    </TextLink>
                </div>
                <PasswordInput
                    id="current_password"
                    name="current_password"
                    class="mt-1 block w-full"
                    autocomplete="current-password"
                    placeholder="Masukkan kata sandi saat ini"
                    required
                />
                <InputError :message="errors.current_password" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Kata sandi baru</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                    placeholder="Masukkan kata sandi baru"
                    :passwordrules="passwordRules"
                    required
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">
                    Konfirmasi kata sandi baru
                </Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    class="mt-1 block w-full"
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi baru"
                    :passwordrules="passwordRules"
                    required
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="update-password-button"
                >
                    <Spinner v-if="processing" />
                    <KeyRound v-else class="size-4" />
                    Simpan Kata Sandi
                </Button>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-show="recentlySuccessful"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-600 dark:text-emerald-400"
                    >
                        <CheckCircle2 class="size-4" />
                        Kata sandi berhasil diperbarui.
                    </p>
                </Transition>
            </div>
        </Form>
    </div>
</template>
