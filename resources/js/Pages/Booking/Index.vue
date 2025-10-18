<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
const props = defineProps({
  services: Array,
  csrf_token: String
})

const selectedVariantId = ref(null)
const selectedDate = ref(new Date().toISOString().slice(0, 10))
const week = ref([])
const slots = ref([])
const showModal = ref(false)
const form = useForm({
  customer_name: '',
  customer_phone: '',
  date: '',
  time: '',
})

const selectedVariant = computed(() => {
  if (!selectedVariantId.value) return null
  for (const s of props.services) {
    const v = s.variants.find(x => x.id === selectedVariantId.value)
    if (v) return v
  }
  return null
})

async function loadWeek(dateStr) {
  const url = `/api/week?date=${encodeURIComponent(dateStr)}`
  const res = await fetch(url)
  week.value = await res.json()
}

async function loadSlots() {
  slots.value = []
  if (!selectedVariantId.value || !selectedDate.value) return
  const url = `/api/variants/${selectedVariantId.value}/slots?date=${encodeURIComponent(selectedDate.value)}`
  const res = await fetch(url)
  slots.value = await res.json()
}

function selectDay(d) {
  selectedDate.value = d.date
  loadSlots()
}

function selectSlot(time) {
  form.date = selectedDate.value
  form.time = time
  showModal.value = true
}

async function submitBooking() {
  if (!selectedVariantId.value) return
  const url = `/api/variants/${selectedVariantId.value}/book`
  const res = await fetch(url, {
    method: 'POST',
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      'X-CSRF-TOKEN': props.csrf_token,
    },
    body: JSON.stringify(form.data())
  })
  if (res.ok) {
    showModal.value = false
    form.reset()
    slots.value = []
    selectedVariantId.value = null
    await loadWeek(new Date().toISOString().slice(0, 10))
  } else {
    const j = await res.json().catch(() => ({}))
    alert(j.message || 'Ошибка бронирования')
  }
}

onMounted(() => loadWeek(selectedDate.value))
</script>

<template>

  <Head title="Бронирование" />
  <div class="max-w-4xl mx-auto p-6 space-y-6">
    <h1 class="text-2xl font-bold">Бронирование услуг</h1>

    <div>
      <h2 class="font-semibold mb-2">1) Выберите услугу</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
        <div v-for="s in services" :key="s.id" class="border rounded p-3">
          <div class="font-medium mb-2">{{ s.name }}</div>
          <div class="flex flex-wrap gap-2">
            <button v-for="v in s.variants" :key="v.id" class="px-3 py-1 rounded border"
              :class="selectedVariantId === v.id ? 'bg-blue-600 text-white' : 'bg-white'"
              @click="selectedVariantId = v.id; loadSlots()">{{ v.name }}</button>
          </div>
        </div>
      </div>
    </div>

    <div>
      <h2 class="font-semibold mb-2">2) Выберите день недели</h2>
      <div class="flex gap-2 overflow-x-auto">
        <button v-for="d in week" :key="d.date" class="px-3 py-2 rounded border min-w-24" :disabled="d.isSunday"
          :class="selectedDate === d.date ? 'bg-blue-600 text-white' : 'bg-white'" @click="selectDay(d)">
          <div class="text-sm">{{ d.date }}</div>
          <div class="text-xs" v-if="d.isSunday">Вск (недоступно)</div>
        </button>
      </div>
    </div>

    <div>
      <h2 class="font-semibold mb-2">3) Доступные слоты</h2>
      <div class="flex gap-2 flex-wrap">
        <button v-for="t in slots" :key="t" class="px-3 py-2 rounded border" @click="selectSlot(t)">{{ t }}</button>
        <div v-if="selectedVariantId && slots.length === 0" class="text-gray-500">Нет доступных слотов</div>
      </div>
    </div>

    <div v-if="showModal" class="fixed inset-0 bg-black/30 flex items-center justify-center">
      <div class="bg-white p-4 rounded shadow w-full max-w-md space-y-3">
        <h3 class="font-semibold">Подтвердить бронь</h3>
        <div class="text-sm text-gray-700">Дата: {{ form.date }}, Время: {{ form.time }}, Вариант: {{
          selectedVariant?.name }}</div>
        <div class="space-y-2">
          <input v-model="form.customer_name" class="w-full border rounded px-3 py-2" placeholder="Имя" />
          <input v-model="form.customer_phone" class="w-full border rounded px-3 py-2" placeholder="Телефон" />
        </div>
        <div class="flex justify-end gap-2">
          <button class="px-3 py-2 border rounded" @click="showModal = false">Отмена</button>
          <button class="px-3 py-2 bg-blue-600 text-white rounded" @click="submitBooking">Забронировать</button>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.min-w-24 {
  min-width: 6rem;
}
</style>

