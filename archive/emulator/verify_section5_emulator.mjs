import http from 'http';
import fs from 'fs';
import path from 'path';

async function getWsUrl() {
  const res = await fetch('http://127.0.0.1:9223/json');
  const pages = await res.json();
  const page = pages.find(p => p.type === 'page');
  if (!page) throw new Error('No page target found on CDP 9223');
  return page.webSocketDebuggerUrl;
}

class CDPClient {
  constructor(wsUrl) {
    this.wsUrl = wsUrl;
    this.id = 1;
  }

  async connect() {
    this.ws = new WebSocket(this.wsUrl);
    await new Promise((resolve, reject) => {
      this.ws.onopen = resolve;
      this.ws.onerror = reject;
    });
  }

  send(method, params = {}) {
    return new Promise((resolve, reject) => {
      const curId = this.id++;
      const handler = (evt) => {
        const msg = JSON.parse(evt.data);
        if (msg.id === curId) {
          this.ws.removeEventListener('message', handler);
          if (msg.error) reject(msg.error);
          else resolve(msg.result);
        }
      };
      this.ws.addEventListener('message', handler);
      this.ws.send(JSON.stringify({ id: curId, method, params }));
    });
  }

  async eval(expression) {
    const res = await this.send('Runtime.evaluate', {
      expression,
      returnByValue: true,
      awaitPromise: true
    });
    if (res?.exceptionDetails) {
      console.error('EVAL EXCEPTION:', res.exceptionDetails);
    }
    return res?.result?.value;
  }

  async navigate(url, waitMs = 2500) {
    await this.send('Page.navigate', { url });
    await new Promise(r => setTimeout(r, waitMs));
  }

  async captureScreenshot(outputPath) {
    const res = await this.send('Page.captureScreenshot', { format: 'png' });
    const buffer = Buffer.from(res.data, 'base64');
    fs.writeFileSync(outputPath, buffer);
    console.log(`Screenshot saved to: ${outputPath}`);
  }

  close() {
    if (this.ws) this.ws.close();
  }
}

async function run() {
  console.log('=== Verifying Section 5: Clinic Store on Android WebView ===');
  const wsUrl = await getWsUrl();
  const cdp = new CDPClient(wsUrl);
  await cdp.connect();
  console.log('Connected to CDP.');

  const report = {
    clinic4_catalog: null,
    clinic4_productDetails: null,
    clinic4_cartAndCheckout: null,
    clinic5_isolationCheck: null,
    zeroQuestionMarks: true
  };

  // ────────────────────────────────────────────────────────────
  // TASK 1: Clinic 4 Store Catalog (/mobile/store?clinic_id=4)
  // ────────────────────────────────────────────────────────────
  console.log('\n[1/4] Checking Store Catalog for Clinic 4 (Dr. Yassin)...');
  await cdp.navigate('http://127.0.0.1/mobile/store?clinic_id=4');

  const catalog4 = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasQM = text.includes('????');
    const products = Array.from(document.querySelectorAll('.store-product-item')).map(el => ({
      name: el.getAttribute('data-name') || el.innerText.split('\\n')[0],
      category: el.getAttribute('data-category')
    }));
    const hasThermometer = text.includes('ميزان حرارة ديجيتال');
    const hasNebulizer = text.includes('نيبولايزر');
    const hasHiddenProduct = text.includes('قطرات فيتامين د');
    const cartBadge = document.getElementById('cartBadgeCounter')?.innerText || '0';
    const searchInput = !!document.getElementById('store-search-input');
    const categoriesBar = !!document.getElementById('store-categories-bar');

    return {
      hasQM,
      productCount: products.length,
      hasThermometer,
      hasNebulizer,
      hasHiddenProduct,
      cartBadge,
      hasSearchInput: searchInput,
      hasCategoriesBar: categoriesBar,
      title: document.title
    };
  })()`);
  console.log('Catalog 4 Result:', catalog4);

  report.clinic4_catalog = {
    productsRendered: catalog4.hasThermometer && catalog4.hasNebulizer,
    hiddenProductFiltered: !catalog4.hasHiddenProduct,
    searchAndCategoriesActive: catalog4.hasSearchInput && catalog4.hasCategoriesBar,
    noGlyphCorruption: !catalog4.hasQM
  };
  if (catalog4.hasQM) report.zeroQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TASK 2: Product Details Screen (/mobile/store/product/1?clinic_id=4)
  // ────────────────────────────────────────────────────────────
  console.log('\n[2/4] Checking Product Details for Product 1 (Thermometer)...');
  await cdp.navigate('http://127.0.0.1/mobile/store/product/1?clinic_id=4');

  const detailsData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasQM = text.includes('????');
    const hasTitle = text.includes('ميزان حرارة ديجيتال للأطفال');
    const hasPrice = text.includes('150');
    const hasAddToCartBtn = document.querySelector('form button[type="submit"], button.add-to-cart') !== null;
    return {
      hasQM,
      hasTitle,
      hasPrice,
      hasAddToCartBtn,
      snippet: text.slice(0, 300)
    };
  })()`);
  console.log('Product Details Result:', detailsData);

  report.clinic4_productDetails = {
    titleAndPriceAccurate: detailsData.hasTitle && detailsData.hasPrice,
    addToCartAvailable: detailsData.hasAddToCartBtn,
    noGlyphCorruption: !detailsData.hasQM
  };
  if (detailsData.hasQM) report.zeroQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TASK 3: Add to Cart & Checkout Flow
  // ────────────────────────────────────────────────────────────
  console.log('\n[3/4] Testing Add to Cart and Navigating to Cart Screen...');
  // Click add to cart on details page or via form
  await cdp.eval(`(() => {
    const btn = document.querySelector('form button[type="submit"], button.add-to-cart');
    if (btn) btn.click();
  })()`);
  await new Promise(r => setTimeout(r, 2000));

  await cdp.navigate('http://127.0.0.1/mobile/store/cart?clinic_id=4');

  const cartData = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasQM = text.includes('????');
    const hasItems = !text.includes('سلتك فارغة');
    const hasCheckoutBtn = text.includes('إرسال الطلب') || text.includes('الدفع عند الاستلام');
    const hasAddressField = document.querySelector('textarea[name="delivery_address"], input[name="delivery_address"]') !== null;
    return {
      hasQM,
      hasItems,
      hasCheckoutBtn,
      hasAddressField,
      snippet: text.slice(0, 350)
    };
  })()`);
  console.log('Cart Page Data:', cartData);

  report.clinic4_cartAndCheckout = {
    cartHasItems: cartData.hasItems,
    checkoutActionReady: cartData.hasCheckoutBtn && cartData.hasAddressField,
    noGlyphCorruption: !cartData.hasQM
  };
  if (cartData.hasQM) report.zeroQuestionMarks = false;

  // ────────────────────────────────────────────────────────────
  // TASK 4: Clinic 5 Tenant Isolation Check
  // ────────────────────────────────────────────────────────────
  console.log('\n[4/4] Verifying Tenant Isolation on Clinic 5 (Dr. Farida)...');
  await cdp.navigate('http://127.0.0.1/mobile/store?clinic_id=5');

  const catalog5 = await cdp.eval(`(() => {
    const text = document.body.innerText;
    const hasQM = text.includes('????');
    const hasGlucose = text.includes('جهاز قياس السكر الذكي');
    const hasStrips = text.includes('شرائط اختبار السكر');
    const hasPediatricProducts = text.includes('ميزان حرارة ديجيتال للأطفال') || text.includes('نيبولايزر');
    return {
      hasQM,
      hasGlucose,
      hasStrips,
      hasPediatricProducts,
      snippet: text.slice(0, 300)
    };
  })()`);
  console.log('Catalog 5 (Farida) Result:', catalog5);

  report.clinic5_isolationCheck = {
    dermaInternalProductsPresent: catalog5.hasGlucose && catalog5.hasStrips,
    pediatricProductsIsolated: !catalog5.hasPediatricProducts,
    noGlyphCorruption: !catalog5.hasQM
  };
  if (catalog5.hasQM) report.zeroQuestionMarks = false;

  // Return to Clinic 4 Store for final official screenshot
  console.log('\nReturning to Clinic 4 Store for final evidence capture...');
  await cdp.navigate('http://127.0.0.1/mobile/store?clinic_id=4');
  await new Promise(r => setTimeout(r, 1500));

  const evidencePath = path.resolve('archive/emulator/android-app-audit/evidence-s5.png');
  await cdp.captureScreenshot(evidencePath);

  console.log('\n========================================');
  console.log('SECTION 5 AUDIT REPORT:');
  console.log(JSON.stringify(report, null, 2));
  console.log('========================================');

  cdp.close();
}

run().catch(console.error);
