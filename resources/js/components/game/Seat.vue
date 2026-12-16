<script setup lang="ts">
import { usePage, router } from '@inertiajs/vue3';
import { useEcho } from '@laravel/echo-vue';
import { onMounted, computed, ref } from 'vue';
import type { PageProps, HandDealt } from '@/interfaces';

const page = usePage<PageProps>();
const game = page.props.game;

const props = defineProps({
    position: {
        type: Number,
        required: true,
    },
    seat: {
        type: Object,
        required: false,
    },
});

const gameUser = computed(() => page.props.gameUser);
const seatEmpty = computed(() => props.seat?.user_id === false);
const satHere = computed(() => {
    return gameUser.value
        ? gameUser.value?.user_id == props.seat?.user_id
        : false;
});

const errors = ref(page.props.errors.position || null);

useEcho(
    `App.Models.GameUser.${gameUser.value?.id}`,
    ['.hand.dealt'],
    (event: HandDealt) => {
        // console.log(event);
    },
);

onMounted(() => {});

function sit() {
    router.post(
        `/game/${game.code}/sit`,
        {
            position: props.position,
        },
        {
            only: ['gameUser', 'board', 'gameUserCards'],
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => {},
        },
    );
}

function stand() {
    router.post(
        `/game/${game.code}/stand`,
        {
            position: props.position,
        },
        {
            only: ['gameUser'],
            preserveScroll: true,
            preserveState: true,
        },
    );
}
</script>
<template>
    <div>
        <p>seat {{ props.position + 1 }}</p>
        <button
            v-if="seatEmpty"
            @click="sit"
            :disabled="gameUser?.in_game"
            class="m-2 rounded border border-1 p-2"
            :class="
                gameUser?.in_game
                    ? 'cursor-not-allowed bg-gray-400'
                    : 'bg-green-300'
            "
        >
            sit down
        </button>
        <div v-else>
            <p class="text-xl">{{ props.seat?.name }}</p>
            <button
                v-if="satHere"
                @click="stand"
                class="m-2 rounded border border-1 bg-blue-300 p-2"
            >
                stand up
            </button>
        </div>
        <p v-if="errors">{{ errors }}</p>
    </div>
</template>
