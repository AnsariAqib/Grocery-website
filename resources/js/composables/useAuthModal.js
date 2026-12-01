import { ref } from 'vue';

const isAuthModalOpen = ref(false);
const initialTab = ref('login');

export function useAuthModal() {
  function openAuthModal(tab = 'login') {
    initialTab.value = tab === 'register' ? 'register' : 'login';
    isAuthModalOpen.value = true;
  }

  function closeAuthModal() {
    isAuthModalOpen.value = false;
  }

  return {
    isAuthModalOpen,
    initialTab,
    openAuthModal,
    closeAuthModal,
  };
}
