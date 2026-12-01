let products = [
    {
        id: 1, 
        name: "Laptop", 
        price: 8000, 
        stock: 5, 
        sold: 12,
    },
    {
        id: 2, 
        name: "Mouse", 
        price: 150, 
        stock: 20, 
        sold: 35,
    },
    {
        id: 3, 
        name: "Keyboard", 
        price: 350, 
        stock: 0, 
        sold: 18,
    },
    {
        id: 4, 
        name: "Monitor", 
        price: 2200, 
        stock: 4, 
        sold: 8,
    },
    {
        id: 5, 
        name: "Headphones", 
        price: 600, 
        stock: 15, 
        sold: 25,
    },
    {
        id: 6, 
        name: "Webcam", 
        price: 450, 
        stock: 3, 
        sold: 5,
    },
];
function calculateproduct(products){
    let counter=products.length;
    return counter;
};

function totalstock(products){
    let total_stock=0;
    for(let product of products){
        total_stock+=product.stock;
    };
    return total_stock;
};

function calculateTotalRevenue(products){
    let total_revenue=0;
    for(let product of products){
        total_revenue+=product.price*product.sold;
    };
    return total_revenue;
}

function findBestSeller(products){
    let best=products[0];
    for(let product of products){
        if(product.sold>best.sold){
            best=product;
        };
    };
    return best;
};

function countOutOfStock(products){
    let counter=0;
    for (let product of products){
        if(product.stock===0){
            counter++;
        };
    };
    return counter;
};

function analyzeproduct(products){
    let total_products=calculateproduct(products);
    let total_stock=totalstock(products);
    let total_revenue=calculateTotalRevenue(products);
    let best_product=findBestSeller(products);
    let out_of_stock=countOutOfStock(products);
    
    return `
    =============== STORE REPORT =================\n
    Total Products :\t ${total_products},\n
    Total Stock :\t ${total_stock},\n
    Total Revenue :\t ${total_revenue} MAD,\n
    Best Seller :\t ${best_product.name} ${best_product.price} MAD,\n
    Out Of Stock :\t ${out_of_stock},\n
    ===============================================
    `;
};
let result=analyzeproduct(products);
console.log(result);
