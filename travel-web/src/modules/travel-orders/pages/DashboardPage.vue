<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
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

const feedback = reactive({
  type: '',
  message: '',
})

const filters = reactive({
  status: '',
  destination: '',
})

const form = reactive({
  destination: '',
  departure_date: '',
  return_date: '',
})

const orders = ref([])

const isAdmin = computed(() => Boolean(user.value?.is_admin))

async function fetchMe() {
  try {
    user.value = await fetchAuthenticatedUser()
  } catch {
    clearSession()
    router.push({ name: ROUTE_NAMES.LOGIN })
  }
}

function setFeedback(type, message) {
  feedback.type = type
  feedback.message = message
}

function clearFeedback() {
  setFeedback('', '')
}

async function fetchOrders() {
  loadingList.value = true
  clearFeedback()

  try {
    orders.value = await listTravelOrders(filters)
  } catch (error) {
    setFeedback('error', error?.response?.data?.message ?? 'Erro ao carregar pedidos.')
  } finally {
    loadingList.value = false
  }
}

async function createOrder() {
  creating.value = true
  clearFeedback()

  try {
    await createTravelOrder({
      destination: form.destination,
      departure_date: form.departure_date,
      return_date: form.return_date,
    })

    setFeedback('success', 'Pedido criado com sucesso.')
    form.destination = ''
    form.departure_date = ''
    form.return_date = ''
    await fetchOrders()
  } catch (error) {
    setFeedback('error', error?.response?.data?.message ?? 'Erro ao criar pedido.')
  } finally {
    creating.value = false
  }
}

async function updateStatus(order, status) {
  updatingId.value = order.id
  clearFeedback()

  try {
    await updateTravelOrderStatus(order.id, status)
    setFeedback('success', 'Status atualizado com sucesso.')
    await fetchOrders()
  } catch (error) {
    setFeedback('error', error?.response?.data?.message ?? 'Erro ao atualizar status.')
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

  return true
}

onMounted(async () => {
  await fetchMe()
  await fetchOrders()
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
          Destino
          <input v-model="form.destination" required placeholder="Cidade / Pais" />
        </label>

        <label>
          Data de ida
          <input v-model="form.departure_date" type="date" required />
        </label>

        <label>
          Data de volta
          <input v-model="form.return_date" type="date" required />
        </label>

        <button :disabled="creating" type="submit">
          <span v-if="creating" class="spinner" />
          {{ creating ? 'Criando...' : 'Criar pedido' }}
        </button>
      </form>
    </section>

    <section class="card">
      <div class="card-header">
        <h2>Dashboard</h2>

        <form class="filters" @submit.prevent="fetchOrders">
          <select v-model="filters.status">
            <option value="">Todos os status</option>
            <option value="solicitado">Solicitado</option>
            <option value="aprovado">Aprovado</option>
            <option value="cancelado">Cancelado</option>
          </select>

          <input v-model="filters.destination" placeholder="Filtrar por destino" />
          <button type="submit">Filtrar</button>
        </form>
      </div>

      <p v-if="feedback.message" :class="['feedback', feedback.type]">
        {{ feedback.message }}
      </p>

      <div v-if="loadingList" class="loading-block">
        <span class="spinner" /> Carregando pedidos...
      </div>

      <div v-else class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Solicitante</th>
              <th>Destino</th>
              <th>Ida</th>
              <th>Volta</th>
              <th>Status</th>
              <th>Acoes</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="order in orders" :key="order.id">
              <td>#{{ order.id }}</td>
              <td>{{ order.requester_name }}</td>
              <td>{{ order.destination }}</td>
              <td>{{ order.departure_date }}</td>
              <td>{{ order.return_date }}</td>
              <td>
                <span :class="['status', order.status]">{{ order.status }}</span>
              </td>
              <td class="actions">
                <button
                  v-if="canUpdate(order)"
                  :disabled="updatingId === order.id"
                  class="approve"
                  @click="updateStatus(order, 'aprovado')"
                >
                  Aprovar
                </button>
                <button
                  v-if="canUpdate(order)"
                  :disabled="updatingId === order.id"
                  class="cancel"
                  @click="updateStatus(order, 'cancelado')"
                >
                  Cancelar
                </button>
                <span v-if="!canUpdate(order)">-</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</template>
