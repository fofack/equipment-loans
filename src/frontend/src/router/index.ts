import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: HomeView,
    },
    {
      path: '/about',
      name: 'about',
      // Découpage du code par route :
      // un fichier séparé (About.[hash].js) est généré pour cette route
      // et chargé seulement quand elle est visitée.
      component: () => import('../views/AboutView.vue'),
    },
  ],
})

export default router
