const axios = require('axios');
const cheerio = require('cheerio');

async function scrapeMusinsa() {
    try {
        const response = await axios.get('https://www.musinsa.com/ranking/best', {
            headers: {
                'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
            }
        });
        const $ = cheerio.load(response.data);
        const products = [];
        
        $('#goodsRankList .li_box').each((i, el) => {
            const brand = $(el).find('.item_title').text().trim();
            const name = $(el).find('.list_info a').attr('title');
            let priceText = $(el).find('.price').text().trim();
            // priceText has original price and sale price like "39,000원 35,100원"
            // Get the last number
            const priceMatches = priceText.match(/[\d,]+/g);
            let price = 0;
            let original_price = 0;
            if (priceMatches) {
                 price = parseInt(priceMatches[priceMatches.length - 1].replace(/,/g, ''));
                 original_price = parseInt(priceMatches[0].replace(/,/g, ''));
            }
            
            let imgUrl = $(el).find('.list_img img').attr('data-original') || $(el).find('.list_img img').attr('src');
            if (imgUrl && imgUrl.startsWith('//')) {
                imgUrl = 'https:' + imgUrl;
            }
            
            if (brand && name && price && imgUrl) {
                products.push({
                    brand,
                    name,
                    category: 'Tops', // just a default
                    original_price,
                    price,
                    image_url: imgUrl
                });
            }
        });
        
        console.log(JSON.stringify(products.slice(0, 5), null, 2));
        console.log("Total scraped: " + products.length);
    } catch (e) {
        console.error(e.message);
    }
}

scrapeMusinsa();
