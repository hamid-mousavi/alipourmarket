export const STORE_NAME = process.env.STORE_NAME || 'فروشگاه علی‌پور';
export const SUPPORT_PHONE = process.env.SUPPORT_PHONE || '021-91000000';

export const TRUST_ITEMS = [
  {
    icon: 'shield',
    title: 'ضمانت اصالت کالا',
    text: 'تضمین اصل بودن محصولات',
    svg: '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
  },
  {
    icon: 'truck',
    title: 'ارسال به سراسر کشور',
    text: 'ارسال سریع و مطمئن',
    svg: '<path d="M3 6h11v10H3z"/><path d="M14 10h4l3 3v3h-7"/><circle cx="7.5" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
  },
  {
    icon: 'headset',
    title: 'پشتیبانی',
    text: 'پاسخگویی در ساعات کاری',
    svg: '<path d="M4 14v-2a8 8 0 0116 0v2"/><rect x="3" y="14" width="4" height="6" rx="1.5"/><rect x="17" y="14" width="4" height="6" rx="1.5"/><path d="M19 20c0 1-2 2-5 2"/>',
  },
  {
    icon: 'card',
    title: 'پرداخت امن',
    text: 'پرداخت آنلاین از درگاه معتبر',
    svg: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
  },
];

export const CATEGORIES = [
  { id: 1, slug: 'mobile', name: 'موبایل', description: 'جدیدترین گوشی‌های هوشمند با گارانتی معتبر و ارسال سریع.' },
  { id: 2, slug: 'laptop', name: 'لپ‌تاپ', description: 'لپ‌تاپ‌های کاری، دانشجویی و حرفه‌ای.' },
  { id: 3, slug: 'tablet', name: 'تبلت', description: 'تبلت‌های سبک برای مطالعه، طراحی و سرگرمی.' },
  { id: 4, slug: 'charger', name: 'شارژر موبایل', description: 'آداپتور و شارژرهای فست‌شارژ اصلی.' },
  { id: 5, slug: 'case', name: 'کیف و قاب', description: 'قاب‌های محافظ و کیف‌های ضدضربه.' },
  { id: 6, slug: 'audio', name: 'هدفون و هندزفری', description: 'هدفون‌های بی‌سیم، هندزفری و اسپیکر بلوتوثی.' },
  { id: 7, slug: 'smartwatch', name: 'ساعت هوشمند', description: 'ساعت‌های هوشمند ورزشی و کلاسیک.' },
  { id: 8, slug: 'cable', name: 'کابل و تبدیل', description: 'کابل‌های شارژ سریع و تبدیل‌های استاندارد.' },
  { id: 9, slug: 'speaker', name: 'اسپیکر', description: 'اسپیکرهای قابل حمل و خانگی با صدای شفاف.' },
  { id: 10, slug: 'accessories', name: 'لوازم جانبی', description: 'پاوربانک، هارد اکسترنال و پکیج‌های کاربردی.' },
];

export const BRANDS = [
  { id: 1, slug: 'brand-1', name: 'سامسونگ' },
  { id: 2, slug: 'brand-2', name: 'شیائومی' },
  { id: 3, slug: 'brand-3', name: 'اپل' },
  { id: 4, slug: 'brand-4', name: 'انکر' },
  { id: 5, slug: 'brand-5', name: 'باسئوس' },
  { id: 6, slug: 'brand-6', name: 'اسپیکرو' },
];

export const COLORS = [
  { slug: 'black', name: 'مشکی', hex: '#1a1d20' },
  { slug: 'silver', name: 'نقره‌ای', hex: '#cbd2d9' },
  { slug: 'navy', name: 'سرمه‌ای', hex: '#1e3a5f' },
  { slug: 'green', name: 'سبز تیره', hex: '#184242' },
  { slug: 'orange', name: 'نارنجی', hex: '#f27a1a' },
];

export const PRODUCTS = [
  {
    id: 101,
    slug: 'phone-s25-256',
    name: 'گوشی هوشمند مدل S25 ظرفیت ۲۵۶ گیگابایت رم ۸',
    categoryId: 1,
    brandId: 1,
    price: 30000000,
    regularPrice: 33500000,
    inStock: true,
    featured: true,
    sku: 'ALP-S25-256',
    colors: ['black', 'silver', 'navy'],
    specs: [
      { label: 'حافظه داخلی', value: '۲۵۶ گیگابایت' },
      { label: 'حافظه رم', value: '۸ گیگابایت' },
      { label: 'گارانتی', value: '۱۸ ماهه معتبر' },
      { label: 'اقلام همراه', value: 'کابل شارژ تایپ-سی، دفترچه راهنما' },
    ],
    description: 'نمایشگر روشن و باکیفیت، عملکرد روان در کاربری روزمره و باتری بادوام برای استفاده طولانی‌مدت.',
  },
  {
    id: 102,
    slug: 'phone-a57-5g-256',
    name: 'گوشی هوشمند مدل A57 نسل ۵ ظرفیت ۲۵۶ گیگابایت',
    categoryId: 1,
    brandId: 1,
    price: 18400000,
    regularPrice: 19900000,
    inStock: true,
    featured: true,
    sku: 'ALP-A57-256',
    colors: ['black', 'green'],
    specs: [
      { label: 'حافظه داخلی', value: '۲۵۶ گیگابایت' },
      { label: 'حافظه رم', value: '۸ گیگابایت' },
      { label: 'شبکه', value: '۵G' },
      { label: 'گارانتی', value: '۱۸ ماهه معتبر' },
    ],
    description: 'ترکیب عالی از طراحی مدرن، پشتیبانی از ۵G و شارژدهی مناسب.',
  },
  {
    id: 103,
    slug: 'phone-a37-256',
    name: 'گوشی هوشمند مدل A37 ظرفیت ۲۵۶ گیگابایت رم ۱۲',
    categoryId: 1,
    brandId: 1,
    price: 14800000,
    regularPrice: 14800000,
    inStock: true,
    featured: false,
    sku: 'ALP-A37-256',
    colors: ['black', 'silver'],
    specs: [
      { label: 'حافظه داخلی', value: '۲۵۶ گیگابایت' },
      { label: 'حافظه رم', value: '۱۲ گیگابایت' },
      { label: 'گارانتی', value: '۱۸ ماهه معتبر' },
    ],
    description: 'گزینه‌ای اقتصادی با حافظه بالا و اجرای سریع برنامه‌ها.',
  },
  {
    id: 104,
    slug: 'phone-note-14-pro-256',
    name: 'گوشی هوشمند مدل N14 پرو ظرفیت ۲۵۶ گیگابایت',
    categoryId: 1,
    brandId: 2,
    price: 16200000,
    regularPrice: 17800000,
    inStock: true,
    featured: true,
    sku: 'ALP-N14P-256',
    colors: ['black', 'navy', 'green'],
    specs: [
      { label: 'حافظه داخلی', value: '۲۵۶ گیگابایت' },
      { label: 'حافظه رم', value: '۸ گیگابایت' },
      { label: 'گارانتی', value: '۱۸ ماهه معتبر' },
    ],
    description: 'دوربین باکیفیت، صفحه نمایش روان و شارژ سریع مناسب استفاده روزانه.',
  },
  {
    id: 105,
    slug: 'external-hdd-2tb',
    name: 'هارد اکسترنال ۲ ترابایت مدل پایه با گارانتی ۲۲ ماهه',
    categoryId: 10,
    brandId: 4,
    price: 6990000,
    regularPrice: 7600000,
    inStock: true,
    featured: true,
    sku: 'ALP-HDD-2TB',
    colors: ['black'],
    specs: [
      { label: 'ظرفیت', value: '۲ ترابایت' },
      { label: 'رابط', value: 'USB 3.2' },
      { label: 'گارانتی', value: '۲۲ ماهه' },
    ],
    description: 'مناسب پشتیبان‌گیری سریع از اطلاعات، فیلم و اسناد کاری.',
  },
  {
    id: 106,
    slug: 'smartwatch-classic',
    name: 'ساعت هوشمند ورزشی مدل کلاسیک با بند سیلیکونی',
    categoryId: 7,
    brandId: 2,
    price: 3799000,
    regularPrice: 4300000,
    inStock: true,
    featured: true,
    sku: 'ALP-SW-CLS',
    colors: ['black', 'orange'],
    specs: [
      { label: 'جنس بند', value: 'سیلیکون ضدحساسیت' },
      { label: 'مقاومت در برابر آب', value: 'دارد (IP68)' },
      { label: 'شارژدهی', value: 'تا ۱۰ روز' },
    ],
    description: 'پایش ضربان قلب، قدم‌شمار و اعلان‌های گوشی با طراحی سبک.',
  },
  {
    id: 107,
    slug: 'speaker-bluetooth-15w',
    name: 'اسپیکر بلوتوثی قابل حمل توان ۱۵ وات ضدآب',
    categoryId: 9,
    brandId: 6,
    price: 3600000,
    regularPrice: 4100000,
    inStock: true,
    featured: false,
    sku: 'ALP-SPK-15W',
    colors: ['black', 'navy'],
    specs: [
      { label: 'توان خروجی', value: '۱۵ وات' },
      { label: 'اتصال', value: 'بلوتوث ۵.۳' },
      { label: 'مقاومت', value: 'ضد پاشش آب' },
    ],
    description: 'صدای رسا و بیس متعادل با باتری بادوام برای سفر و فضای باز.',
  },
  {
    id: 108,
    slug: 'powerbank-20000-fast',
    name: 'پاوربانک ۲۰۰۰۰ میلی‌آمپر فست‌شارژ دو خروجی',
    categoryId: 10,
    brandId: 4,
    price: 2450000,
    regularPrice: 2900000,
    inStock: true,
    featured: true,
    sku: 'ALP-PB-20K',
    colors: ['black', 'silver'],
    specs: [
      { label: 'ظرفیت', value: '۲۰۰۰۰ میلی‌آمپر ساعت' },
      { label: 'توان شارژ', value: '۲۲.۵ وات' },
      { label: 'تعداد خروجی', value: '۲ عدد' },
    ],
    description: 'شارژ ایمن و سریع گوشی و تبلت با محافظت در برابر نوسان.',
  },
  {
    id: 109,
    slug: 'charger-20w-dual',
    name: 'شارژر دیواری ۲۰ وات دو پورت همراه کابل تبدیل',
    categoryId: 4,
    brandId: 5,
    price: 1180000,
    regularPrice: 1450000,
    inStock: true,
    featured: false,
    sku: 'ALP-CHG-20W',
    colors: ['silver', 'black'],
    specs: [
      { label: 'توان', value: '۲۰ وات' },
      { label: 'پورت‌ها', value: 'USB-C و USB-A' },
      { label: 'اقلام همراه', value: 'کابل شارژ' },
    ],
    description: 'جمع‌وجور و مناسب شارژ روزانه انواع گوشی‌های هوشمند.',
  },
  {
    id: 110,
    slug: 'pack-screen-cable-6x',
    name: 'پکیج ۶ عددی محافظ صفحه و کابل اقتصادی',
    categoryId: 8,
    brandId: 5,
    price: 920000,
    regularPrice: 1150000,
    inStock: true,
    featured: false,
    sku: 'ALP-PCK-6X',
    colors: ['black'],
    specs: [
      { label: 'تعداد اقلام', value: '۶ عدد' },
      { label: 'نوع کابل', value: 'Type-C' },
    ],
    description: 'مجموعه کاربردی و به‌صرفه برای محافظت و شارژ روزمره.',
  },
  {
    id: 111,
    slug: 'car-charger-45w-pack3',
    name: 'پک ۳ عددی شارژر فندکی ۴۵ وات با کابل',
    categoryId: 4,
    brandId: 5,
    price: 1650000,
    regularPrice: 1990000,
    inStock: false,
    featured: false,
    sku: 'ALP-CAR-45W',
    colors: ['black'],
    specs: [
      { label: 'توان خروجی', value: '۴۵ وات' },
      { label: 'تعداد در بسته', value: '۳ عدد' },
    ],
    description: 'شارژ پرسرعت درون خودرو با بدنه مقاوم در برابر حرارت.',
  },
  {
    id: 112,
    slug: 'phone-a07-64',
    name: 'گوشی هوشمند مدل A07 ظرفیت ۶۴ گیگابایت رم ۴',
    categoryId: 1,
    brandId: 1,
    price: 6850000,
    regularPrice: 7300000,
    inStock: true,
    featured: false,
    sku: 'ALP-A07-64',
    colors: ['black', 'green'],
    specs: [
      { label: 'حافظه داخلی', value: '۶۴ گیگابایت' },
      { label: 'حافظه رم', value: '۴ گیگابایت' },
    ],
    description: 'گوشی سبک و کاربردی با قیمت مناسب برای کارهای روزمره.',
  },
];

export const HERO_SLIDES = [
  {
    id: 'hero-slide-1',
    badge: 'پیشنهاد ویژه',
    title: 'همراه مطمئن در سفر و روزمره',
    subtitle: 'نسل جدید گوشی‌های بادوام و لوازم جانبی',
    link: '/shop',
    linkLabel: 'مشاهده و خرید',
    image: '/assets/images/hero-placeholder.svg',
  },
  {
    id: 'hero-slide-2',
    badge: 'تخفیف محدود',
    title: 'لوازم جانبی اصلی با ارسال سریع',
    subtitle: 'شارژر، پاوربانک، کابل و ساعت هوشمند با ضمانت اصالت',
    link: '/shop?sale=1',
    linkLabel: 'مشاهده تخفیف‌ها',
    image: '/assets/images/hero-placeholder.svg',
  },
];

export const PERSIAN_DIGITS = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];

export function toFaDigits(value) {
  return String(value ?? '').replace(/[0-9]/g, d => PERSIAN_DIGITS[Number(d)]);
}

export function formatPrice(amount) {
  const num = Number(amount || 0);
  const formatted = num.toLocaleString('en-US');
  return `${toFaDigits(formatted)} تومان`;
}

export function getDiscountPercent(product) {
  if (!product.regularPrice || product.regularPrice <= product.price) return null;
  const pct = Math.round(((product.regularPrice - product.price) / product.regularPrice) * 100);
  return pct > 0 ? `${toFaDigits(pct)}٪` : null;
}

export function getCategoryById(id) {
  return CATEGORIES.find(c => c.id === Number(id)) || null;
}

export function getCategoryBySlug(slug) {
  return CATEGORIES.find(c => c.slug === slug) || null;
}

export function getBrandById(id) {
  return BRANDS.find(b => b.id === Number(id)) || null;
}

export function getColorBySlug(slug) {
  return COLORS.find(c => c.slug === slug) || null;
}

export function getBrandsByCategory() {
  const map = {};
  for (const cat of CATEGORIES) {
    const brandIds = new Set(PRODUCTS.filter(p => p.categoryId === cat.id).map(p => p.brandId));
    map[cat.id] = BRANDS.filter(b => brandIds.has(b.id));
  }
  return map;
}

export function getMenuGroups() {
  const brandsByCat = getBrandsByCategory();
  return CATEGORIES.slice(0, 8).map(cat => ({
    ...cat,
    url: `/category/${cat.slug}`,
    brands: brandsByCat[cat.id] || [],
  }));
}

export function filterAndSortProducts({ categoryId, brandIds = [], colorSlugs = [], search = '', saleOnly = false, sort = 'newest' } = {}) {
  let list = [...PRODUCTS];
  if (categoryId) {
    list = list.filter(p => p.categoryId === Number(categoryId));
  }
  if (brandIds.length) {
    const set = new Set(brandIds.map(Number));
    list = list.filter(p => set.has(p.brandId));
  }
  if (colorSlugs.length) {
    const set = new Set(colorSlugs);
    list = list.filter(p => p.colors.some(c => set.has(c)));
  }
  if (saleOnly) {
    list = list.filter(p => p.regularPrice > p.price);
  }
  if (search) {
    const q = search.trim().toLowerCase();
    list = list.filter(p => p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || (getBrandById(p.brandId)?.name || '').toLowerCase().includes(q));
  }
  switch (sort) {
    case 'price':
      list.sort((a, b) => a.price - b.price);
      break;
    case 'price-desc':
      list.sort((a, b) => b.price - a.price);
      break;
    case 'bestselling':
    case 'popularity':
      list.sort((a, b) => Number(b.featured) - Number(a.featured) || b.id - a.id);
      break;
    case 'newest':
    default:
      list.sort((a, b) => b.id - a.id);
      break;
  }
  return list;
}
