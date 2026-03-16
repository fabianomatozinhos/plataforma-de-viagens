<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue'
import { VueDatePicker } from '@vuepic/vue-datepicker'
import '@vuepic/vue-datepicker/dist/main.css'
import { ptBR } from 'date-fns/locale'
import { useRouter } from 'vue-router'
import { ROUTE_NAMES } from '../../../app/router/route-names'
import { fetchAuthenticatedUser, logout as logoutRequest } from '../../auth/services/auth.service'
import { clearSession, getStoredUser } from '../../auth/services/session-storage.service'
import {
  createTravelOrder,
  listTravelOrders,
  updateTravelOrderStatus,
} from '../services/travel-orders.service'

const router = useRouter()
const user = ref(getStoredUser())

const loadingList = ref(false)
const creating = ref(false)
const updatingId = ref(null)

const formFeedback = reactive({
  type: '',
  message: '',
})

const listFeedback = reactive({
  type: '',
  message: '',
})

const filters = reactive({
  status: '',
  destination: '',
})

const form = reactive({
  origin: '',
  destination: '',
})

const orders = ref([])
const AUTO_REFRESH_INTERVAL_MS = 5000
const FEEDBACK_AUTO_HIDE_MS = 4000
const localeCode = 'pt-BR'
const datePickerLocale = ptBR
const AVAILABLE_LOCATIONS = [
  'Sao Paulo',
  'Rio de Janeiro',
  'Belo Horizonte',
  'Brasilia',
  'Curitiba',
  'Porto Alegre',
  'Salvador',
  'Recife',
  'Fortaleza',
  'Manaus',
]

const orderTravelRange = ref(null)
const createdAtRange = ref(null)
const travelPeriodRange = ref(null)
const selectedOrder = ref(null)

let autoRefreshTimerId = null
let silentRefreshInFlight = false
let formFeedbackTimerId = null
let listFeedbackTimerId = null

const isAdmin = computed(() => Boolean(user.value?.is_admin))
const availableDestinationOptions = computed(() => {
  const selectedOrigin = findLocationOption(form.origin)

  return AVAILABLE_LOCATIONS.filter((location) => location !== selectedOrigin)
})

function findLocationOption(value) {
  if (typeof value !== 'string') {
    return ''
  }

  const normalizedValue = value.trim().toLowerCase()

  if (!normalizedValue) {
    return ''
  }

  return AVAILABLE_LOCATIONS.find((location) => location.toLowerCase() === normalizedValue) ?? ''
}

async function fetchMe() {
  try {
    user.value = await fetchAuthenticatedUser()
  } catch {
    clearSession()
    router.push({ name: ROUTE_NAMES.LOGIN })
  }
}

function setFormFeedback(type, message) {
  if (formFeedbackTimerId) {
    window.clearTimeout(formFeedbackTimerId)
    formFeedbackTimerId = null
  }

  formFeedback.type = type
  formFeedback.message = message

  if (!message) {
    return
  }

  formFeedbackTimerId = window.setTimeout(() => {
    clearFormFeedback()
  }, FEEDBACK_AUTO_HIDE_MS)
}

function clearFormFeedback() {
  setFormFeedback('', '')
}

function setListFeedback(type, message) {
  if (listFeedbackTimerId) {
    window.clearTimeout(listFeedbackTimerId)
    listFeedbackTimerId = null
  }

  listFeedback.type = type
  listFeedback.message = message

  if (!message) {
    return
  }

  listFeedbackTimerId = window.setTimeout(() => {
    clearListFeedback()
  }, FEEDBACK_AUTO_HIDE_MS)
}

function clearListFeedback() {
  setListFeedback('', '')
}

function formatDateToIso(date) {
  if (!(date instanceof Date) || Number.isNaN(date.getTime())) {
    return ''
  }

  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')

  return `${year}-${month}-${day}`
}

function formatDateForDisplay(date) {
  return new Intl.DateTimeFormat(localeCode).format(date)
}

function formatApiDateForDisplay(value) {
  if (!value) {
    return '-'
  }

  const normalizedValue = typeof value === 'string' ? value.replace(/\.\d+Z$/, 'Z') : value
  const parsedDate = new Date(normalizedValue)

  if (Number.isNaN(parsedDate.getTime())) {
    return value
  }

  return formatDateForDisplay(parsedDate)
}

function formatApiDateTimeForDisplay(value) {
  if (!value) {
    return '-'
  }

  const normalizedValue = typeof value === 'string' ? value.replace(/\.\d+Z$/, 'Z') : value
  const parsedDate = new Date(normalizedValue)

  if (Number.isNaN(parsedDate.getTime())) {
    return value
  }

  return new Intl.DateTimeFormat(localeCode, {
    dateStyle: 'short',
    timeStyle: 'short',
  }).format(parsedDate)
}

function formatOrderReferenceForDisplay(order) {
  return order.reference_code || order.id
}

function openOrderDetails(order) {
  selectedOrder.value = order
}

function closeOrderDetails() {
  selectedOrder.value = null
}

function handleModalBackdropClick(event) {
  if (event.target === event.currentTarget) {
    closeOrderDetails()
  }
}

function handleEscapeKey(event) {
  if (event.key === 'Escape') {
    closeOrderDetails()
  }
}

function formatRangeForDisplay(value) {
  if (!Array.isArray(value) || value.length !== 2 || !value[0] || !value[1]) {
    return ''
  }

  return `${formatDateForDisplay(value[0])} ate ${formatDateForDisplay(value[1])}`
}

function getRangeBounds(range) {
  if (!Array.isArray(range) || range.length !== 2 || !range[0] || !range[1]) {
    return {
      start: '',
      end: '',
    }
  }

  return {
    start: formatDateToIso(range[0]),
    end: formatDateToIso(range[1]),
  }
}

function buildFilters() {
  const createdRange = getRangeBounds(createdAtRange.value)
  const travelRange = getRangeBounds(travelPeriodRange.value)

  return {
    status: filters.status,
    destination: filters.destination,
    created_from: createdRange.start,
    created_to: createdRange.end,
    travel_from: travelRange.start,
    travel_to: travelRange.end,
  }
}

async function fetchOrders(options = {}) {
  const { silent = false } = options

  if (!silent) {
    loadingList.value = true
    clearListFeedback()
  }

  try {
    orders.value = await listTravelOrders(buildFilters())
  } catch (error) {
    if (!silent) {
      setListFeedback('error', error?.response?.data?.message ?? 'Erro ao carregar pedidos.')
    }
  } finally {
    if (!silent) {
      loadingList.value = false
    }
  }
}

async function refreshOrdersSilently() {
  if (document.hidden || silentRefreshInFlight || loadingList.value || creating.value || updatingId.value) {
    return
  }

  silentRefreshInFlight = true

  try {
    await fetchOrders({ silent: true })
  } finally {
    silentRefreshInFlight = false
  }
}

function stopAutoRefresh() {
  if (!autoRefreshTimerId) {
    return
  }

  window.clearInterval(autoRefreshTimerId)
  autoRefreshTimerId = null
}

function startAutoRefresh() {
  stopAutoRefresh()

  autoRefreshTimerId = window.setInterval(() => {
    void refreshOrdersSilently()
  }, AUTO_REFRESH_INTERVAL_MS)
}

function handleVisibilityChange() {
  if (!document.hidden) {
    void refreshOrdersSilently()
  }
}

async function createOrder() {
  creating.value = true
  clearFormFeedback()

  const travelRange = getRangeBounds(orderTravelRange.value)

  if (!travelRange.start || !travelRange.end) {
    setFormFeedback('error', 'Selecione a data de ida e a data de volta no mesmo calendario.')
    creating.value = false
    return
  }

  const origin = findLocationOption(form.origin)
  const destination = findLocationOption(form.destination)

  if (!origin || !destination) {
    setFormFeedback('error', 'Selecione origem e destino validos da lista de sugestoes.')
    creating.value = false
    return
  }

  if (origin === destination) {
    setFormFeedback('error', 'Origem e destino nao podem ser iguais.')
    creating.value = false
    return
  }

  try {
    await createTravelOrder({
      destination: `${origin} -> ${destination}`,
      departure_date: travelRange.start,
      return_date: travelRange.end,
    })

    setFormFeedback('success', 'Pedido criado com sucesso.')
    form.origin = ''
    form.destination = ''
    orderTravelRange.value = null
    await fetchOrders()
  } catch (error) {
    setFormFeedback('error', error?.response?.data?.message ?? 'Erro ao criar pedido.')
  } finally {
    creating.value = false
  }
}

async function updateStatus(order, status) {
  updatingId.value = order.id
  clearListFeedback()

  try {
    await updateTravelOrderStatus(order.id, status)
    setListFeedback('success', 'Status atualizado com sucesso.')
    await fetchOrders()
  } catch (error) {
    setListFeedback('error', error?.response?.data?.message ?? 'Erro ao atualizar status.')
  } finally {
    updatingId.value = null
  }
}

async function logout() {
  try {
    await logoutRequest()
  } catch {
    // Ignora erro de logout remoto e limpa sessao local.
  }

  clearSession()
  router.push({ name: ROUTE_NAMES.LOGIN })
}

function canUpdate(order) {
  if (!isAdmin.value) return false
  if (order.user_id === user.value?.id) return false
  if (order.status !== 'solicitado') return false

  return true
}

onMounted(async () => {
  await fetchMe()
  await fetchOrders()
  startAutoRefresh()
  document.addEventListener('visibilitychange', handleVisibilityChange)
  document.addEventListener('keydown', handleEscapeKey)
})

onUnmounted(() => {
  stopAutoRefresh()

  if (formFeedbackTimerId) {
    window.clearTimeout(formFeedbackTimerId)
  }

  if (listFeedbackTimerId) {
    window.clearTimeout(listFeedbackTimerId)
  }

  document.removeEventListener('visibilitychange', handleVisibilityChange)
  document.removeEventListener('keydown', handleEscapeKey)
})
</script>

<template>
  <main class="dashboard-layout">
    <header class="topbar">
      <div>
        <h1>Pedidos de Viagem</h1>
        <p>
          Usuario: <strong>{{ user?.name }}</strong>
          <span v-if="isAdmin" class="badge">Administrador</span>
        </p>
      </div>

      <button class="secondary" @click="logout">Sair</button>
    </header>

    <section class="card">
      <h2>Novo pedido</h2>
      <form class="order-form" @submit.prevent="createOrder">
        <label>
          Origem
          <input
            v-model="form.origin"
            list="origin-options"
            required
            autocomplete="off"
            placeholder="Digite para buscar origem"
          />
          <datalist id="origin-options">
            <option v-for="location in AVAILABLE_LOCATIONS" :key="`origin-${location}`" :value="location" />
          </datalist>
        </label>

        <label>
          Destino
          <input
            v-model="form.destination"
            list="destination-options"
            required
            autocomplete="off"
            placeholder="Digite para buscar destino"
          />
          <datalist id="destination-options">
            <option
              v-for="location in availableDestinationOptions"
              :key="`destination-${location}`"
              :value="location"
            />
          </datalist>
        </label>

        <label class="range-field">
          Periodo da viagem
          <VueDatePicker
            v-model="orderTravelRange"
            range
            teleport="body"
            auto-apply
            :enable-time-picker="false"
            :formats="{ input: formatRangeForDisplay }"
            :locale="datePickerLocale"
            placeholder="Selecione ida e volta"
          />
        </label>

        <button :disabled="creating" type="submit">
          <span v-if="creating" class="spinner" />
          {{ creating ? 'Criando...' : 'Criar pedido' }}
        </button>
      </form>

      <p v-if="formFeedback.message" :class="['feedback', formFeedback.type]">
        {{ formFeedback.message }}
      </p>
    </section>

    <section class="card">
      <div class="card-header">
        <h2>Dashboard</h2>

        <form class="filters" @submit.prevent="fetchOrders">
          <label>
            Status
            <select v-model="filters.status">
              <option value="">Todos os status</option>
              <option value="solicitado">Solicitado</option>
              <option value="aprovado">Aprovado</option>
              <option value="cancelado">Cancelado</option>
            </select>
          </label>

          <label>
            Destino
            <input v-model="filters.destination" placeholder="Filtrar por destino" />
          </label>

          <label class="range-field">
            Periodo do pedido
            <VueDatePicker
              v-model="createdAtRange"
              range
                teleport="body"
              auto-apply
              :enable-time-picker="false"
                :formats="{ input: formatRangeForDisplay }"
              :locale="datePickerLocale"
              placeholder="Selecione o periodo"
            />
          </label>

          <label class="range-field">
            Periodo da viagem
            <VueDatePicker
              v-model="travelPeriodRange"
              range
                teleport="body"
              auto-apply
              :enable-time-picker="false"
                :formats="{ input: formatRangeForDisplay }"
              :locale="datePickerLocale"
              placeholder="Selecione o periodo"
            />
          </label>

          <button type="submit">Filtrar</button>
        </form>
      </div>

      <p v-if="listFeedback.message" :class="['feedback', listFeedback.type]">
        {{ listFeedback.message }}
      </p>

      <div v-if="loadingList" class="loading-block">
        <span class="spinner" /> Carregando pedidos...
      </div>

      <div v-else class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th v-if="isAdmin">Solicitante</th>
              <th>Destino</th>
              <th>Ida</th>
              <th>Volta</th>
              <th>Status</th>
              <th>Acoes</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="order in orders"
              :key="order.id"
              class="clickable-row"
              @click="openOrderDetails(order)"
            >
              <td :title="order.id">{{ formatOrderReferenceForDisplay(order) }}</td>
              <td v-if="isAdmin">{{ order.requester_name }}</td>
              <td>{{ order.destination }}</td>
              <td>{{ formatApiDateForDisplay(order.departure_date) }}</td>
              <td>{{ formatApiDateForDisplay(order.return_date) }}</td>
              <td class="status-cell">
                <span :class="['status', order.status]">{{ order.status }}</span>
              </td>
              <td class="actions-cell">
                <div class="actions">
                  <button
                    class="details"
                    type="button"
                    title="Ver detalhes do pedido"
                    aria-label="Ver detalhes do pedido"
                    @click.stop="openOrderDetails(order)"
                  >
                    <svg
                      class="details-icon"
                      viewBox="0 0 24 24"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                      aria-hidden="true"
                    >
                      <path
                        d="M2 12C3.7 8.7 7.2 6 12 6C16.8 6 20.3 8.7 22 12C20.3 15.3 16.8 18 12 18C7.2 18 3.7 15.3 2 12Z"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                      <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8" />
                    </svg>
                  </button>

                  <template v-if="canUpdate(order)">
                    <button
                      :disabled="updatingId === order.id"
                      class="approve icon-action"
                      type="button"
                      title="Aprovar pedido"
                      aria-label="Aprovar pedido"
                      @click.stop="updateStatus(order, 'aprovado')"
                    >
                      <svg
                        class="action-icon"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                      >
                        <path
                          d="M5 12.5L9.2 16.5L19 7.5"
                          stroke="currentColor"
                          stroke-width="2"
                          stroke-linecap="round"
                          stroke-linejoin="round"
                        />
                      </svg>
                    </button>
                    <button
                      :disabled="updatingId === order.id"
                      class="cancel icon-action"
                      type="button"
                      title="Cancelar pedido"
                      aria-label="Cancelar pedido"
                      @click.stop="updateStatus(order, 'cancelado')"
                    >
                      <svg
                        class="action-icon"
                        viewBox="0 0 24 24"
                        fill="none"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                      >
                        <path
                          d="M7 7L17 17M17 7L7 17"
                          stroke="currentColor"
                          stroke-width="2"
                          stroke-linecap="round"
                        />
                      </svg>
                    </button>
                  </template>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div v-if="selectedOrder" class="modal-overlay" @click="handleModalBackdropClick">
      <section class="order-modal" role="dialog" aria-modal="true" aria-labelledby="order-details-title">
        <header class="order-modal-header">
          <div>
            <h3 id="order-details-title">Detalhes do pedido</h3>
            <p>Informacoes completas para consulta</p>
          </div>
          <button class="secondary" type="button" @click="closeOrderDetails">Fechar</button>
        </header>

        <div class="order-modal-grid">
          <div class="detail-item">
            <span>Codigo de referencia</span>
            <strong>{{ formatOrderReferenceForDisplay(selectedOrder) }}</strong>
          </div>
          <div class="detail-item">
            <span>ID tecnico</span>
            <strong>{{ selectedOrder.id }}</strong>
          </div>
          <div class="detail-item detail-item-wide">
            <span>Destino</span>
            <strong>{{ selectedOrder.destination }}</strong>
          </div>
          <div class="detail-item">
            <span>Data de ida</span>
            <strong>{{ formatApiDateForDisplay(selectedOrder.departure_date) }}</strong>
          </div>
          <div class="detail-item">
            <span>Data de volta</span>
            <strong>{{ formatApiDateForDisplay(selectedOrder.return_date) }}</strong>
          </div>
          <div class="detail-item">
            <span>Status</span>
            <strong class="status-inline">
              <span :class="['status', selectedOrder.status]">{{ selectedOrder.status }}</span>
            </strong>
          </div>
          <div class="detail-item">
            <span>Criado em</span>
            <strong>{{ formatApiDateTimeForDisplay(selectedOrder.created_at) }}</strong>
          </div>
          <div class="detail-item">
            <span>Atualizado em</span>
            <strong>{{ formatApiDateTimeForDisplay(selectedOrder.updated_at) }}</strong>
          </div>

          <template v-if="isAdmin">
            <div class="detail-item detail-item-wide section-title">Dados do solicitante</div>
            <div class="detail-item">
              <span>Nome</span>
              <strong>{{ selectedOrder.user?.name || selectedOrder.requester_name || '-' }}</strong>
            </div>
            <div class="detail-item">
              <span>Email</span>
              <strong>{{ selectedOrder.user?.email || '-' }}</strong>
            </div>
            <div class="detail-item detail-item-wide">
              <span>ID do usuario</span>
              <strong>{{ selectedOrder.user_id || '-' }}</strong>
            </div>
          </template>
        </div>
      </section>
    </div>
  </main>
</template>
