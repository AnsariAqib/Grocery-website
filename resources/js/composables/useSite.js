import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Site-wide content shared by HandleInertiaRequests: brand identity, contact
 * details, socials, and WhatsApp config.
 */
export function useSite() {
  const page = usePage();

  const site = computed(() => ({
    brandName: '',
    brandTagline: '',
    logoUrl: '',
    showLogoImage: false,
    businessLegalName: '',
    businessGst: '',
    businessEstablished: '',
    businessServiceArea: '',
    businessWorkingDays: '',
    phonePrimary: '',
    phoneSecondary: '',
    phoneDisplay: '',
    emailPrimary: '',
    emailSecondary: '',
    addressShort: '',
    addressFooter: '',
    addressFull: '',
    storeHours: '',
    footerTagline: '',
    ...(page.props.site || {}),
    social: {
      facebook: null,
      instagram: null,
      youtube: null,
      linkedin: null,
      ...(page.props.site?.social || {}),
    },
  }));

  const whatsapp = computed(() => ({
    enabled: false,
    number: '',
    message: '',
    url: null,
    ...(page.props.whatsapp || {}),
  }));

  /** The footer's two category columns, straight from the catalogue. */
  const footerCategories = computed(() => ({
    store: page.props.footerCategories?.store || [],
    b2b: page.props.footerCategories?.b2b || [],
  }));

  return { site, whatsapp, footerCategories };
}
