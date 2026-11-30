<script setup lang="ts">
import { Link, router, usePage } from "@inertiajs/vue3";
import {
    Building2,
    ClipboardList,
    Home,
    LayoutDashboard,
    LogOut,
    Moon,
    Sun,
} from "@lucide/vue";
import { computed, onMounted, ref } from "vue";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarInset,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarProvider,
    SidebarTrigger,
} from "@/components/ui/sidebar";
import { Toaster } from "@/components/ui/sonner";
import type { MadrasahProfileData } from "@/types/emis";
import type { PmbRegistrationItem } from "@/types/pmb";

defineProps<{
    title?: string;
}>();

const page = usePage();
const profile = computed(
    () => page.props.profile as MadrasahProfileData | undefined,
);
const registration = computed(
    () => page.props.registration as PmbRegistrationItem | undefined,
);

const currentUrl = computed(() => page.url);
const isDark = ref(false);

onMounted(() => {
    isDark.value = document.documentElement.classList.contains("dark");
});

function toggleTheme() {
    isDark.value = !isDark.value;
    document.documentElement.classList.toggle("dark", isDark.value);
    localStorage.setItem("appearance", isDark.value ? "dark" : "light");
}

function logout() {
    router.post("/pmb/orang-tua/logout");
}

const navItems = [
    {
        title: "Dashboard Progres",
        href: "/pmb/orang-tua/dashboard",
        icon: LayoutDashboard,
    },
    {
        title: "Formulir 6-Step PMB",
        href: "/pmb/orang-tua/formulir",
        icon: ClipboardList,
    },
    {
        title: "Beranda Informasi PMB",
        href: "/pmb",
        icon: Home,
    },
];
</script>

<template>
    <SidebarProvider>
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader class="pb-0">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            as-child
                            class="hover:bg-transparent"
                        >
                            <Link href="/pmb/orang-tua/dashboard">
                                <div
                                    class="flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-emerald-600 text-white"
                                >
                                    <img
                                        v-if="profile?.logo_kiri_url"
                                        :src="profile.logo_kiri_url"
                                        alt="Logo"
                                        class="h-full w-full bg-white object-contain p-0.5"
                                    />
                                    <Building2 v-else class="size-4" />
                                </div>
                                <div
                                    class="grid flex-1 text-left text-xs leading-tight"
                                >
                                    <span class="truncate font-bold uppercase">
                                        PORTAL ORTU PMB
                                    </span>
                                    <span
                                        class="truncate text-[10px] text-muted-foreground"
                                    >
                                        {{
                                            profile?.nama_madrasah ||
                                            "MIN 1 CIAMIS"
                                        }}
                                    </span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent class="gap-1 py-2">
                <SidebarGroup>
                    <SidebarGroupLabel>MENU ORANG TUA / WALI</SidebarGroupLabel>
                    <SidebarGroupContent>
                        <SidebarMenu>
                            <SidebarMenuItem
                                v-for="item in navItems"
                                :key="item.href"
                            >
                                <SidebarMenuButton
                                    as-child
                                    :is-active="
                                        currentUrl.startsWith(item.href) &&
                                        (item.href !== '/pmb' ||
                                            currentUrl === '/pmb')
                                    "
                                >
                                    <Link :href="item.href">
                                        <component :is="item.icon" />
                                        <span>{{ item.title }}</span>
                                    </Link>
                                </SidebarMenuButton>
                            </SidebarMenuItem>
                        </SidebarMenu>
                    </SidebarGroupContent>
                </SidebarGroup>
            </SidebarContent>

            <SidebarFooter class="gap-2 border-t border-sidebar-border/60 p-3">
                <div
                    v-if="registration"
                    class="flex items-center gap-2.5 px-1 group-data-[collapsible=icon]:hidden"
                >
                    <div
                        class="flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-600/15 font-mono text-xs font-bold text-emerald-600"
                    >
                        {{ registration.nama.slice(0, 2) }}
                    </div>
                    <div class="min-w-0 flex-1 text-xs">
                        <p class="truncate font-bold uppercase">
                            {{ registration.nama }}
                        </p>
                        <p
                            class="truncate font-mono text-[10px] text-muted-foreground"
                        >
                            {{ registration.no_pendaftaran }}
                        </p>
                    </div>
                </div>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            class="text-red-500 hover:bg-red-500/10 hover:text-red-600"
                            @click="logout"
                        >
                            <LogOut />
                            <span>Keluar Portal</span>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarFooter>
        </Sidebar>

        <SidebarInset>
            <header
                class="flex h-14 shrink-0 items-center justify-between gap-3 border-b border-border/60 px-4"
            >
                <div class="flex items-center gap-2 text-xs">
                    <SidebarTrigger class="-ml-1" />
                    <span class="text-muted-foreground">PMB Madrasah</span>
                    <span class="text-muted-foreground">/</span>
                    <span class="font-semibold text-foreground">
                        {{ title || "Portal Orang Tua" }}
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex size-8 items-center justify-center rounded-lg border border-border/70 text-muted-foreground hover:bg-muted hover:text-foreground"
                        title="Ganti Tema Terang / Gelap"
                        @click="toggleTheme"
                    >
                        <Sun v-if="isDark" class="size-4" />
                        <Moon v-else class="size-4" />
                    </button>
                    <span
                        v-if="registration"
                        class="hidden rounded-full border border-emerald-500/30 bg-emerald-500/10 px-3 py-1 font-mono text-[11px] font-bold text-emerald-600 sm:inline-flex dark:text-emerald-400"
                    >
                        {{ registration.no_pendaftaran }}
                    </span>
                </div>
            </header>

            <div class="flex-1">
                <slot />
            </div>
        </SidebarInset>

        <Toaster />
    </SidebarProvider>
</template>
