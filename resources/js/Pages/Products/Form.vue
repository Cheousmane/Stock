<template>
  <AdminLayout>
    <BaseModal :model-value="open" title="" size="full" :loading="submitting" @update:model-value="onClose">
      <template #header>
        <h3 class="text-base font-extrabold tracking-tight text-text-primary">{{ isEdit ? $t('page.products.edit') : $t('page.products.create') }}</h3>
      </template>
      <form @submit.prevent="submit(false)" class="space-y-5">
        <BaseCard>
          <div class="space-y-4">
            <BaseInput v-model="form.name" :label="$t('form.name')" required :error="errors.name?.[0] || ''" :list="nameSuggestions" />

            <div>
              <BaseInput
                v-model="form.sku"
                :label="$t('form.sku')"
                :required="!autoSku"
                :disabled="autoSku"
                :hint="autoSku ? $t('form.sku_auto') : ''"
                :error="errors.sku?.[0] || ''"
              />
              <button
                type="button"
                class="-mt-1 text-xs font-bold text-[var(--dash-accent)] hover:underline"
                @click="toggleSkuMode"
              >
                {{ autoSku ? $t('form.sku_edit') : $t('form.sku_auto_use') }}
              </button>
            </div>

            <div class="flex gap-2 items-end">
              <div class="flex-1">
                <BaseInput
                  v-model="form.barcode"
                  :label="$t('form.barcode')"
                  :placeholder="$t('form.barcode_placeholder')"
                  :error="errors.barcode?.[0] || ''"
                />
              </div>
              <BaseButton variant="secondary" size="md" class="mb-0.5" @click="form.barcode = generateBarcode()">
                {{ $t('common.generate') }}
              </BaseButton>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <BaseSelect
                  v-model="form.category_id"
                  :label="$t('form.category')"
                  :options="categoryOptions"
                  :error="errors.category_id?.[0] || ''"
                  @change="onCategoryChange"
                />
                <div v-if="newCategoryOpen" class="mt-2 flex items-start gap-2">
                  <BaseInput
                    ref="newCategoryInput"
                    v-model="newCategoryName"
                    size="sm"
                    class="flex-1"
                    :placeholder="$t('form.new_category_placeholder')"
                    @keydown.enter.prevent="createCategory"
                  />
                  <BaseButton size="sm" variant="primary" :loading="creatingCategory" @click="createCategory">
                    {{ $t('common.create') }}
                  </BaseButton>
                  <BaseButton size="sm" variant="ghost" @click="cancelNewCategory">
                    {{ $t('common.cancel') }}
                  </BaseButton>
                </div>
                <p v-if="categoryError" class="mt-1 text-xs font-medium text-red-500">{{ categoryError }}</p>
              </div>

              <BaseSelect
                v-model="form.unit_id"
                :label="$t('form.unit')"
                :options="unitOptions"
                :error="errors.unit_id?.[0] || ''"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <BaseInput
                v-model.number="form.price_xof"
                type="number"
                :label="$t('form.sale_price_xof')"
                required
                min="0"
                step="1"
                placeholder="0"
                :error="errors.price_xof?.[0] || errors.price?.[0] || ''"
                @focus="$event.target.select()"
              />
              <BaseInput
                v-model.number="form.purchase_price_xof"
                type="number"
                :label="$t('form.purchase_price_xof')"
                min="0"
                step="1"
                placeholder="0"
                :hint="$t('form.purchase_price_hint')"
                :error="errors.purchase_price_xof?.[0] || ''"
                @focus="$event.target.select()"
              />
            </div>

            <div
              v-if="showMargin"
              class="flex items-center justify-between gap-3 rounded-xl border border-border/70 bg-surface-secondary/50 px-3.5 py-2.5"
            >
              <span class="text-[11px] font-bold uppercase tracking-wider text-text-tertiary">{{ $t('form.margin_label') }}</span>
              <span
                class="text-sm font-extrabold tabular-nums"
                :class="margin >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'"
              >
                {{ formatFcfa(margin) }}
                <span v-if="marginPercent !== null" class="ml-1 text-xs font-bold opacity-70">({{ marginPercent }} %)</span>
              </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <BaseInput
                v-model.number="form.quantity"
                type="number"
                :label="$t('form.stock_quantity')"
                min="0"
                step="1"
                placeholder="0"
                :error="errors.quantity?.[0] || ''"
                @focus="$event.target.select()"
              />
              <BaseInput
                v-model.number="form.min_stock"
                type="number"
                :label="$t('form.min_stock')"
                min="0"
                step="1"
                placeholder="0"
                :hint="$t('form.min_stock_hint')"
                :error="errors.min_stock?.[0] || ''"
                @focus="$event.target.select()"
              />
            </div>

            <div class="space-y-2">
              <label class="pro-form-label">{{ $t('form.product_image') }}</label>
              <div
                class="flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-border/80 bg-surface-secondary/40 px-4 py-6 text-center cursor-pointer transition-colors hover:border-[var(--dash-accent)]/50 hover:bg-surface-secondary focus:outline-none focus-visible:ring-4 focus-visible:ring-[var(--dash-accent)]/15"
                role="button"
                tabindex="0"
                @click="fileInput?.click()"
                @keydown.enter.prevent="fileInput?.click()"
                @keydown.space.prevent="fileInput?.click()"
                @dragover.prevent
                @drop.prevent="onDrop"
              >
                <input ref="fileInput" type="file" accept="image/*" class="hidden" @change="onFileChange" />
                <input ref="cameraInput" type="file" accept="image/*" capture="environment" class="hidden" @change="onFileChange" />

                <template v-if="previewUrl">
                  <img
                    :src="previewUrl"
                    :alt="form.name || $t('form.product_image')"
                    class="w-28 h-28 rounded-xl object-cover border border-border/70"
                  />
                  <p class="max-w-full truncate text-xs font-medium text-text-tertiary">
                    {{ selectedFile?.name || $t('form.image_current') }}
                  </p>
                  <button
                    v-if="selectedFile"
                    type="button"
                    class="text-xs font-bold text-red-600 hover:underline"
                    @click.stop="clearImage"
                  >
                    {{ $t('form.remove_image') }}
                  </button>
                </template>
                <template v-else>
                  <PhotoIcon class="w-8 h-8 text-text-tertiary" />
                  <p class="text-sm font-semibold text-text-primary">{{ $t('form.image_drop') }}</p>
                  <p class="text-xs text-text-tertiary">{{ $t('form.image_hint') }}</p>
                </template>
              </div>
              <button
                type="button"
                class="inline-flex items-center gap-2 text-xs font-bold text-[var(--dash-accent)] hover:underline sm:hidden"
                @click="cameraInput?.click()"
              >
                <CameraIcon class="w-4 h-4" />{{ $t('form.take_photo') }}
              </button>
              <p v-if="imageError || errors.image?.[0]" class="text-xs font-medium text-red-500">
                {{ imageError || errors.image[0] }}
              </p>
            </div>

            <label class="flex items-start gap-2 cursor-pointer">
              <input v-model="form.is_active" type="checkbox" class="mt-0.5 rounded border-border text-[var(--dash-accent)] focus:ring-[var(--dash-accent)]/30" />
              <span class="flex flex-col">
                <span class="text-sm text-text-primary">{{ $t('form.active_product') }}</span>
                <span class="text-xs font-medium text-text-tertiary">{{ $t('form.active_product_hint') }}</span>
              </span>
            </label>

            <div class="pt-1">
              <button
                type="button"
                class="flex w-full items-center justify-between rounded-xl border border-border/70 bg-surface-secondary/40 px-3.5 py-2.5 text-left text-[13px] font-bold text-text-primary transition-colors hover:bg-surface-secondary"
                :aria-expanded="advancedOpen"
                @click="advancedOpen = !advancedOpen"
              >
                <span>{{ $t('form.advanced_options') }}</span>
                <ChevronDownIcon
                  class="w-4 h-4 text-text-tertiary transition-transform"
                  :class="{ 'rotate-180': advancedOpen }"
                />
              </button>

              <div v-show="advancedOpen" class="mt-4 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <BaseInput
                    v-model.number="form.cost_price_xof"
                    type="number"
                    :label="$t('form.cost_price_xof')"
                    min="0"
                    step="1"
                    placeholder="0"
                    :hint="$t('form.cost_price_hint')"
                    :error="errors.cost_price_xof?.[0] || ''"
                    @focus="$event.target.select()"
                  />
                  <BaseInput
                    v-model.number="form.wholesale_price_xof"
                    type="number"
                    :label="$t('form.wholesale_price_xof')"
                    min="0"
                    step="1"
                    placeholder="0"
                    :error="errors.wholesale_price_xof?.[0] || ''"
                    @focus="$event.target.select()"
                  />
                </div>
                <BaseTextarea v-model="form.description" :label="$t('form.description')" :rows="2" />
              </div>
            </div>
          </div>
        </BaseCard>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
          <BaseButton variant="ghost" @click="onClose">{{ $t('common.cancel') }}</BaseButton>
          <BaseButton
            v-if="!isEdit"
            variant="secondary"
            type="button"
            :loading="submittingMode === 'new'"
            :disabled="submitting"
            @click="submit(true)"
          >
            {{ $t('form.save_and_new') }}
          </BaseButton>
          <BaseButton variant="primary" type="submit" :loading="submittingMode === 'save'" :disabled="submitting">
            {{ $t('common.save') }}
          </BaseButton>
        </div>
      </form>
    </BaseModal>
  </AdminLayout>
</template>

<script setup>
import { ref, reactive, computed, watch, onMounted, onBeforeUnmount, nextTick, inject } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import axios from 'axios';
import { useI18n } from 'vue-i18n';
import AdminLayout from '../../Components/AdminLayout.vue';
import BaseButton from '../../Components/ui/BaseButton.vue';
import BaseCard from '../../Components/ui/BaseCard.vue';
import BaseModal from '../../Components/ui/BaseModal.vue';
import BaseInput from '../../Components/ui/BaseInput.vue';
import BaseSelect from '../../Components/ui/BaseSelect.vue';
import BaseTextarea from '../../Components/ui/BaseTextarea.vue';
import { PhotoIcon, CameraIcon, ChevronDownIcon } from '@heroicons/vue/24/outline';
import { useSuggestions } from '../../composables/useSuggestions';
import { usePermissions } from '../../composables/usePermissions';

const {
  saveValue: saveProductName,
  list: nameSuggestions,
} = useSuggestions('product_name');

const { can } = usePermissions();
const { t: $t, locale } = useI18n();
const route = useRoute();
const router = useRouter();
const showToast = inject('showToast', (msg, type) => console.log('[toast]', type, msg));
const isEdit = computed(() => !!route.params.id);

const submittingMode = ref(null);
const submitting = computed(() => submittingMode.value !== null);
const errors = reactive({});
const open = ref(true);

function onClose() {
  open.value = false;
  router.push({ name: 'Products' });
}

const selectedFile = ref(null);
const previewUrl = ref(null);
const existingImageUrl = ref(null);
const imageError = ref('');
const fileInput = ref(null);
const cameraInput = ref(null);
let objectUrl = null;

const categories = ref([]);
const units = ref([]);
const newCategoryOpen = ref(false);
const newCategoryName = ref('');
const newCategoryInput = ref(null);
const creatingCategory = ref(false);
const categoryError = ref('');
const advancedOpen = ref(false);
let previousCategoryId = '';

const form = reactive({
  name: '', sku: '', barcode: '', category_id: '', unit_id: '', description: '',
  price_xof: '', purchase_price_xof: '', cost_price_xof: '', wholesale_price_xof: '',
  quantity: '', min_stock: '', is_active: true,
});

const autoSku = ref(!isEdit.value);

const categoryOptions = computed(() => {
  const options = [
    { value: '', label: $t('form.select_category') },
    ...categories.value.map((c) => ({ value: c.id, label: c.name })),
  ];
  if (can('create_category')) {
    options.push({ separator: true }, { value: '__new_category__', label: $t('form.new_category') });
  }
  return options;
});

const unitOptions = computed(() => [
  { value: '', label: $t('form.select_unit') },
  ...units.value.map((u) => ({ value: u.id, label: u.code ? `${u.name} (${u.code})` : u.name })),
]);

const salePrice = computed(() => Number(form.price_xof) || 0);
const purchasePrice = computed(() => Number(form.purchase_price_xof) || 0);
const margin = computed(() => salePrice.value - purchasePrice.value);
const marginPercent = computed(() => (purchasePrice.value > 0 ? Math.round((margin.value / purchasePrice.value) * 100) : null));
const showMargin = computed(() => salePrice.value > 0 || purchasePrice.value > 0);

function formatFcfa(value) {
  const amount = Number(value) || 0;
  const number = new Intl.NumberFormat(locale.value === 'en' ? 'en-US' : 'fr-FR', { maximumFractionDigits: 0 }).format(amount);
  return `${number} FCFA`;
}

function generateSku(name) {
  const initials = (name || 'PDT')
    .split(/\s+/)
    .filter(Boolean)
    .map((w) => w.charAt(0))
    .join('')
    .slice(0, 4)
    .toUpperCase();
  const now = new Date();
  const pad = (n) => String(n).padStart(2, '0');
  const date = `${String(now.getFullYear()).slice(-2)}${pad(now.getMonth() + 1)}${pad(now.getDate())}`;
  const suffix = Math.random().toString(36).slice(2, 6).toUpperCase();
  return `${initials}-${date}-${suffix}`;
}

watch(
  () => form.name,
  () => {
    if (autoSku.value) form.sku = generateSku(form.name);
  }
);

watch(
  () => form.category_id,
  (value) => {
    if (value !== '__new_category__') previousCategoryId = value;
  }
);

function toggleSkuMode() {
  autoSku.value = !autoSku.value;
  if (autoSku.value) form.sku = generateSku(form.name);
}

function generateBarcode() {
  const prefix = '2';
  const timestamp = Date.now().toString().slice(-11);
  const random = Math.floor(Math.random() * 100).toString().padStart(2, '0');
  return prefix + timestamp + random;
}

function onCategoryChange(value) {
  if (value !== '__new_category__') return;
  form.category_id = previousCategoryId;
  newCategoryOpen.value = true;
  newCategoryName.value = '';
  categoryError.value = '';
  nextTick(() => newCategoryInput.value?.$el?.querySelector('input')?.focus());
}

function cancelNewCategory() {
  newCategoryOpen.value = false;
  newCategoryName.value = '';
  categoryError.value = '';
}

async function createCategory() {
  const name = newCategoryName.value.trim();
  if (!name || creatingCategory.value) {
    if (!name) categoryError.value = $t('common.required');
    return;
  }

  creatingCategory.value = true;
  categoryError.value = '';
  try {
    const { data } = await axios.post('/categories', { name });
    const category = data.data ?? data;
    categories.value.push(category);
    form.category_id = category.id;
    previousCategoryId = category.id;
    newCategoryOpen.value = false;
    newCategoryName.value = '';
    showToast($t('form.category_created'), 'success');
  } catch (err) {
    categoryError.value = err.response?.data?.errors?.name?.[0]
      || err.response?.data?.message
      || $t('form.category_create_error');
  } finally {
    creatingCategory.value = false;
  }
}

function processFile(file) {
  imageError.value = '';
  if (!file) return;
  if (!file.type.startsWith('image/')) {
    imageError.value = $t('form.image_invalid');
    return;
  }
  if (file.size > 2 * 1024 * 1024) {
    imageError.value = $t('form.image_too_large');
    return;
  }
  if (objectUrl) URL.revokeObjectURL(objectUrl);
  objectUrl = URL.createObjectURL(file);
  selectedFile.value = file;
  previewUrl.value = objectUrl;
  errors.image = undefined;
}

function onFileChange(event) {
  processFile(event.target.files?.[0]);
  event.target.value = '';
}

function onDrop(event) {
  processFile(event.dataTransfer?.files?.[0]);
}

function clearImage() {
  if (objectUrl) URL.revokeObjectURL(objectUrl);
  objectUrl = null;
  selectedFile.value = null;
  previewUrl.value = existingImageUrl.value;
  imageError.value = '';
  if (fileInput.value) fileInput.value.value = '';
  if (cameraInput.value) cameraInput.value.value = '';
}

onMounted(async () => {
  try {
    const { data: catData } = await axios.get('/categories');
    categories.value = catData.data ?? catData ?? [];
  } catch {}

  try {
    const { data: unitData } = await axios.get('/units', { params: { per_page: 100 } });
    units.value = unitData.data ?? unitData ?? [];
  } catch {}

  if (!isEdit.value) {
    form.sku = generateSku(form.name);
    return;
  }

  autoSku.value = false;
  try {
    const { data } = await axios.get(`/products/${route.params.id}`);
    const product = data.data ?? data;
    form.name = product.name ?? '';
    form.sku = product.sku ?? '';
    form.barcode = product.barcode ?? '';
    form.category_id = product.category_id ?? '';
    form.unit_id = product.unit_id ?? '';
    form.description = product.description ?? '';
    form.price_xof = product.price_xof ?? product.price ?? '';
    form.purchase_price_xof = product.purchase_price_xof ?? '';
    form.cost_price_xof = product.cost_price_xof ?? '';
    form.wholesale_price_xof = product.wholesale_price_xof ?? '';
    form.quantity = product.quantity ?? '';
    form.min_stock = product.min_stock ?? '';
    form.is_active = product.is_active ?? true;
    advancedOpen.value = !!(
      product.description ||
      product.cost_price_xof ||
      product.wholesale_price_xof
    );
    if (product.image_url) {
      existingImageUrl.value = product.image_url;
      previewUrl.value = product.image_url;
    }
  } catch {
    showToast($t('page.products.load_error'), 'error');
    router.push({ name: 'Products' });
  }
});

onBeforeUnmount(() => {
  if (objectUrl) URL.revokeObjectURL(objectUrl);
});

async function submit(andNew = false) {
  if (submitting.value) return;
  submittingMode.value = andNew ? 'new' : 'save';
  Object.assign(errors, {});
  imageError.value = '';

  try {
    const num = (v) => (v === '' || v === null || v === undefined ? null : Number(v));
    const data = {
      name: form.name,
      sku: form.sku,
      barcode: form.barcode || '',
      category_id: form.category_id || null,
      unit_id: form.unit_id || null,
      description: form.description || '',
      price_xof: num(form.price_xof),
      purchase_price_xof: num(form.purchase_price_xof),
      cost_price_xof: num(form.cost_price_xof),
      wholesale_price_xof: num(form.wholesale_price_xof),
      quantity: num(form.quantity),
      min_stock: num(form.min_stock),
      is_active: form.is_active === true,
    };
    const payload = selectedFile.value ? buildFormData(data) : data;

    if (isEdit.value) {
      await axios.post(`/products/${route.params.id}`, payload, { params: { _method: 'PUT' } });
    } else {
      await axios.post('/products', payload);
    }

    saveProductName(form.name);

    if (andNew && !isEdit.value) {
      showToast($t('page.products.create_success'), 'success');
      resetForNext();
    } else {
      showToast(isEdit.value ? $t('page.products.update_success') : $t('page.products.create_success'), 'success');
      router.push({ name: 'Products' });
    }
  } catch (err) {
    if (err.response?.status === 422) {
      const msgs = err.response.data.errors || {};
      Object.assign(errors, msgs);
      const first = Object.values(msgs).flat()[0];
      if (first) showToast(first, 'error');
    } else {
      showToast($t('page.products.save_error'), 'error');
    }
  } finally {
    submittingMode.value = null;
  }
}

function resetForNext() {
  form.name = '';
  form.sku = generateSku('');
  form.barcode = '';
  form.description = '';
  form.price_xof = '';
  form.purchase_price_xof = '';
  form.cost_price_xof = '';
  form.wholesale_price_xof = '';
  form.quantity = '';
  form.min_stock = '';
  form.is_active = true;
  autoSku.value = true;
  advancedOpen.value = false;
  cancelNewCategory();
  Object.assign(errors, {});
  imageError.value = '';
  clearImage();

  nextTick(() => {
    document.querySelector('.modal-panel')?.scrollTo({ top: 0, behavior: 'smooth' });
    document.querySelector('.modal-panel input')?.focus();
  });
}

function buildFormData(data) {
  const fd = new FormData();
  for (const key of Object.keys(data)) {
    const val = data[key];
    if (val === null || val === undefined || val === '') continue;
    if (typeof val === 'boolean') {
      fd.append(key, val ? '1' : '0');
    } else {
      fd.append(key, val);
    }
  }
  if (selectedFile.value) {
    fd.append('image', selectedFile.value);
  }
  return fd;
}
</script>
