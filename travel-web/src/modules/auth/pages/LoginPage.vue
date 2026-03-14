<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ROUTE_NAMES } from '../../../app/router/route-names'
import { login } from '../services/auth.service'
import { setSession } from '../services/session-storage.service'

const router = useRouter()

const email = ref('')
const password = ref('')
const loading = ref(false)
const message = ref('')

async function handleLogin() {
  loading.value = true
  message.value = ''

  try {
    const data = await login({
      email: email.value,
      password: password.value,
    })

    setSession(data.token, data.user)
    await router.push({ name: ROUTE_NAMES.DASHBOARD })
  } catch (error) {
    message.value = error?.response?.data?.message ?? 'Nao foi possivel realizar login.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="auth-layout">
    <section class="auth-card">
      <h1>Painel de Viagens Corporativas</h1>
      <p>Entre com sua conta para gerenciar pedidos.</p>

      <form @submit.prevent="handleLogin" class="auth-form">
        <label>
          E-mail
          <input v-model="email" type="email" required placeholder="nome@empresa.com" />
        </label>

        <label>
          Senha
          <input v-model="password" type="password" required minlength="6" placeholder="******" />
        </label>

        <button :disabled="loading" type="submit">
          <span v-if="loading" class="spinner" />
          {{ loading ? 'Entrando...' : 'Entrar' }}
        </button>
      </form>

      <p v-if="message" class="feedback error">{{ message }}</p>
    </section>
  </main>
</template>
