import { ref } from 'vue';

const isAuthModalOpen = ref(false);
const initialTab = ref('login');
const redirectTo = ref(null);
const prefillEmail = ref('');

export function useAuthModal() {
  function openAuthModal(tab = 'login', redirect = null, email = '') {
    initialTab.value = tab === 'register' ? 'register' : 'login';
    redirectTo.value = typeof redirect === 'string' && redirect.length > 0 ? redirect : null;
    prefillEmail.value = typeof email === 'string' ? email.trim() : '';
    isAuthModalOpen.value = true;
  }

  function closeAuthModal() {
    isAuthModalOpen.value = false;
    redirectTo.value = null;
    prefillEmail.value = '';
  }

  return {
    isAuthModalOpen,
    initialTab,
    redirectTo,
    prefillEmail,
    openAuthModal,
    closeAuthModal,
  };
}
