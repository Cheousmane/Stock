<template>
  <AdminLayout>
    <BaseModal :model-value="open" title="" size="lg" :loading="submitting" @update:model-value="onClose">
      <template #header>
        <h3 class="text-base font-extrabold tracking-tight text-text-primary">{{ isEdit ? $t('page.customers.edit') : $t('page.customers.new') }}</h3>
      </template>
      <form @submit.prevent="submit(false)" class="space-y-5">
        <BaseCard>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <BaseInput ref="nameInput" v-model="form.name" :label="$t('form.name')" required :error="errors.name?.[0] || ''" :list="suggestions.name" autofocus />
            <BaseInput v-model="form.phone" type="tel" :label="$t('form.phone')" required :error="errors.phone?.[0] || ''" :list="suggestions.phone" :placeholder="phonePlaceholder" :hint="$t('page.customers.phone_hint')" @blur="checkDuplicatePhone" />
          </div>
          <p v-if="duplicateCustomer" class="mt-2 text-xs font-medium text-amber-600 dark:text-amber-400">
            {{ $t('page.customers.duplicate_phone_warning', { name: duplicateCustomer.name }) }}
          </p>

          <div class="mt-4">
            <button
              type="button"
              class="inline-flex items-center text-sm font-semibold text-[var(--dash-accent)] hover:underline rounded-md px-1 -mx-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--dash-accent)]/25"
              @click="showAdvanced = !showAdvanced"
            >
              {{ showAdvanced ? $t('page.customers.hide_advanced') : $t('page.customers.show_advanced') }}
            </button>
          </div>

          <div v-if="showAdvanced" class="mt-4 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <BaseSelect v-model="customerType" :label="$t('page.customers.type_label')" :options="customerTypeOptions" />
              <BaseInput v-model="form.email" type="email" :label="$t('form.email')" :error="errors.email?.[0] || ''" :list="suggestions.email" placeholder="nom@exemple.com" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <BaseSelect v-model="form.country" :label="$t('form.country')" :options="countryOptions" :error="errors.country?.[0] || ''" />
              <BaseInput v-model="form.city" :label="$t('form.city')" :error="errors.city?.[0] || ''" :list="citySuggestions" />
            </div>

            <BaseTextarea v-model="form.address" :label="$t('form.address')" :rows="2" />
            <BaseInput
              v-model.number="form.credit_limit_xof"
              type="number"
              min="0"
              step="1"
              :label="$t('page.customers.credit_limit_label')"
              :hint="$t('page.customers.credit_limit_hint')"
              :error="errors.credit_limit_xof?.[0] || ''"
              :placeholder="$t('page.customers.credit_limit_placeholder')"
            />

            <div v-if="customerType === 'company'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <BaseInput v-model="form.tax_number" :label="$t('page.customers.tax_number_label')" :error="errors.tax_number?.[0] || ''" />
              <BaseInput v-model="form.registration_number" :label="$t('page.customers.registration_number_label')" :error="errors.registration_number?.[0] || ''" />
            </div>

            <BaseTextarea v-model="form.notes" :label="$t('page.customers.notes_label')" :rows="2" :error="errors.notes?.[0] || ''" />
          </div>
        </BaseCard>

        <div class="flex items-center justify-end gap-3">
          <BaseButton variant="ghost" type="button" @click="onClose">{{ $t('common.cancel') }}</BaseButton>
          <BaseButton v-if="!isEdit" variant="secondary" type="button" :loading="submittingMode === 'new'" :disabled="submitting" @click="submit(true)">
            {{ $t('form.save_and_new') }}
          </BaseButton>
          <BaseButton variant="primary" type="submit" :loading="submittingMode === 'save'" :disabled="submitting">{{ $t('common.save') }}</BaseButton>
        </div>
      </form>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, onMounted, inject, nextTick, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseTextarea from '../../Components/ui/BaseTextarea.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import { useSuggestions } from '../../composables/useSuggestions';

const {
  saveValue: saveName,
  list: nameSuggestions,
} = useSuggestions('customer_name');
const {
  saveValue: saveEmail,
  list: emailSuggestions,
} = useSuggestions('customer_email');
const {
  saveValue: savePhone,
  list: phoneSuggestions,
} = useSuggestions('customer_phone');
const suggestions = computed(() => ({
  name: nameSuggestions.value,
  email: emailSuggestions.value,
  phone: phoneSuggestions.value,
}));

const route = useRoute();
const router = useRouter();
const { t: $t } = useI18n();
const showToast = inject('showToast', (msg, type) => console.log('[toast]', type, msg));
const isEdit = computed(() => !!route.params.id);
const submittingMode = ref(null);
const submitting = computed(() => submittingMode.value !== null);
const showAdvanced = ref(false);
const errors = reactive({});
const open = ref(true);
const nameInput = ref(null);
const duplicateCustomer = ref(null);

const customerType = ref('individual');
const customerTypeOptions = computed(() => [
  { value: 'individual', label: $t('page.customers.type_individual') },
  { value: 'company', label: $t('page.customers.type_company') },
]);

const countryOptions = [
  { value: '', label: '—' },
  { value: 'Mali', label: 'Mali (+223)' },
  { value: "Côte d'Ivoire", label: "Côte d'Ivoire (+225)" },
  { value: 'Sénégal', label: 'Sénégal (+221)' },
  { value: 'Burkina Faso', label: 'Burkina Faso (+226)' },
  { value: 'Guinée', label: 'Guinée (+224)' },
  { value: 'Niger', label: 'Niger (+227)' },
  { value: 'Togo', label: 'Togo (+228)' },
  { value: 'Bénin', label: 'Bénin (+229)' },
  { value: 'Cameroun', label: 'Cameroun (+237)' },
  { value: 'France', label: 'France (+33)' },
];

const dialCodes = {
  'Mali': '+223',
  "Côte d'Ivoire": '+225',
  'Sénégal': '+221',
  'Burkina Faso': '+226',
  'Guinée': '+224',
  'Niger': '+227',
  'Togo': '+228',
  'Bénin': '+229',
  'Cameroun': '+237',
  'France': '+33',
};

const phonePlaceholder = computed(() => {
  const map = {
    'Mali': '+223 70 00 00 00',
    "Côte d'Ivoire": '+225 07 00 00 00',
    'Sénégal': '+221 77 000 00 00',
    'Burkina Faso': '+226 70 00 00 00',
    'Guinée': '+224 620 00 00 00',
    'Niger': '+227 90 00 00 00',
    'Togo': '+228 90 00 00 00',
    'Bénin': '+229 90 00 00 00',
    'Cameroun': '+237 6 00 00 00 00',
    'France': '+33 6 00 00 00 00',
  };
  return map[form.country] || '+223 70 00 00 00';
});

const citySuggestions = computed(() => {
  const byCountry = {
    'Mali': ['Bamako', 'Sikasso', 'Ségou', 'Mopti', 'Kayes', 'Koutiala', 'Gao', 'Tombouctou'],
    "Côte d'Ivoire": ['Abidjan', 'Bouaké', 'Yamoussoukro', 'San-Pédro', 'Daloa'],
    'Sénégal': ['Dakar', 'Thiès', 'Saint-Louis', 'Kaolack', 'Ziguinchor'],
    'Burkina Faso': ['Ouagadougou', 'Bobo-Dioulasso', 'Koudougou'],
  };
  return byCountry[form.country] || [];
});

function onClose() {
  open.value = false;
  router.push({ name: 'Customers' });
}

const form = reactive({
  name: '',
  email: '',
  phone: '',
  address: '',
  city: '',
  country: 'Mali',
  tax_number: '',
  registration_number: '',
  credit_limit_xof: null,
  notes: '',
  is_active: true,
});

watch(() => form.country, (next, prev) => {
  const prevCode = dialCodes[prev];
  const nextCode = dialCodes[next];
  if (!nextCode) return;
  const raw = String(form.phone || '').trim();
  if (!raw) {
    return;
  }
  if (prevCode && raw.startsWith(prevCode)) {
    form.phone = nextCode + raw.slice(prevCode.length);
  } else if (!raw.startsWith('+')) {
    form.phone = `${nextCode} ${raw.replace(/^0+/, '')}`.trim();
  }
});

function normalizePhone(value) {
  return String(value || '').replace(/[\s.\-()]/g, '').trim();
}

function normalizePhoneForSave(value) {
  let phone = String(value || '').trim().replace(/[\s.\-()]/g, '');
  if (!phone) return null;
  if (phone.startsWith('00')) phone = `+${phone.slice(2)}`;
  if (!phone.startsWith('+')) {
    const code = dialCodes[form.country];
    if (code) {
      const digits = phone.replace(/^0+/, '');
      phone = `${code}${digits}`;
    }
  }
  return phone;
}

async function checkDuplicatePhone() {
  duplicateCustomer.value = null;
  const phone = normalizePhone(form.phone);
  if (!phone || phone.length < 6) return;
  try {
    const { data } = await axios.get('/customers', { params: { search: form.phone, per_page: 5 } });
    const rows = data.data ?? data ?? [];
    const match = rows.find((c) => normalizePhone(c.phone) === phone && String(c.id) !== String(route.params.id || ''));
    duplicateCustomer.value = match || null;
  } catch {
    // silent
  }
}

function focusName() {
  nextTick(() => {
    setTimeout(() => {
      const el = nameInput.value?.$el?.querySelector('input') || nameInput.value?.$el;
      el?.focus?.({ preventScroll: true });
    }, 50);
  });
}

onMounted(async () => {
  if (isEdit.value) {
    try {
      const { data } = await axios.get(`/customers/${route.params.id}`);
      const c = data.data ?? data;
      form.name = c.name ?? '';
      form.email = c.email ?? '';
      form.phone = c.phone ?? '';
      form.address = c.address ?? '';
      form.city = c.city ?? '';
      form.country = c.country ?? 'Mali';
      form.tax_number = c.tax_number ?? '';
      form.registration_number = c.registration_number ?? '';
      form.credit_limit_xof = c.credit_limit_xof ?? null;
      form.notes = c.notes ?? '';
      form.is_active = c.is_active ?? true;
      showAdvanced.value = !!(c.email || c.address || c.city || c.country || c.tax_number || c.registration_number || c.credit_limit_xof || c.notes);
      customerType.value = (c.tax_number || c.registration_number) ? 'company' : 'individual';
      focusName();
    } catch {
      router.push({ name: 'Customers' });
    }
  } else {
    focusName();
  }
});

async function submit(andNew = false) {
  if (submitting.value) return;
  submittingMode.value = andNew ? 'new' : 'save';
  Object.keys(errors).forEach((k) => delete errors[k]);

  if (!form.name?.trim()) {
    errors.name = [$t('common.required')];
  }
  if (!form.phone?.trim()) {
    errors.phone = [$t('common.required')];
  }
  if (Object.keys(errors).length > 0) {
    submittingMode.value = null;
    return;
  }

  try {
    const normalizedPhone = normalizePhoneForSave(form.phone);
    if (normalizedPhone) form.phone = normalizedPhone;

    const payload = {
      name: form.name,
      email: form.email || null,
      phone: normalizedPhone,
      address: form.address || null,
      city: form.city || null,
      country: form.country || null,
      tax_number: customerType.value === 'company' ? (form.tax_number || null) : null,
      registration_number: customerType.value === 'company' ? (form.registration_number || null) : null,
      credit_limit_xof: form.credit_limit_xof === '' || form.credit_limit_xof === null ? null : Number(form.credit_limit_xof),
      notes: form.notes || null,
      is_active: !!form.is_active,
    };

    if (isEdit.value) {
      await axios.put(`/customers/${route.params.id}`, payload);
      showToast($t('page.customers.updated'), 'success');
      open.value = false;
      router.push({ name: 'Customers' });
    } else {
      await axios.post('/customers', payload);
      showToast($t('page.customers.created'), 'success');
      saveName(form.name);
      saveEmail(form.email);
      savePhone(form.phone);
      if (andNew) {
        resetForNext();
      } else {
        open.value = false;
        setTimeout(() => router.push({ name: 'Customers' }), 100);
      }
    }
  } catch (err) {
    if (err.response?.status === 422) {
      Object.assign(errors, err.response.data.errors || {});
      const first = Object.values(errors).flat()[0];
      if (first) showToast(first, 'error');
    } else {
      showToast($t('common.save_error'), 'error');
    }
  } finally {
    submittingMode.value = null;
  }
}

function resetForNext() {
  form.name = '';
  form.email = '';
  form.phone = '';
  form.address = '';
  form.city = '';
  form.tax_number = '';
  form.registration_number = '';
  form.credit_limit_xof = null;
  form.notes = '';
  // keep country/type/is_active as convenience
  duplicateCustomer.value = null;
  Object.keys(errors).forEach((k) => delete errors[k]);
  focusName();
}
</script>
