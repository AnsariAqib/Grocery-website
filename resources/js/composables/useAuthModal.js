import { ref } from 'vue';

const isAuthModalOpen = ref(false);
const initialTab = ref('login');
const redirectTo = ref(null);

export function useAuthModal() {
  function openAuthModal(tab = 'login', redirect = null) {
    initialTab.value = tab === 'register' ? 'register' : 'login';
    redirectTo.value = typeof redirect === 'string' && redirect.length > 0 ? redirect : null;
    isAuthModalOpen.value = true;
  }

  function closeAuthModal() {
    isAuthModalOpen.value = false;
    redirectTo.value = null;
  }

  return {
    isAuthModalOpen,
    initialTab,
    redirectTo,
    openAuthModal,
    closeAuthModal,
  };
}
