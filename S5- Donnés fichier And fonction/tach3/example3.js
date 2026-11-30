
let products = [
    {
        id: 1,
        name: "Laptop", 
        price: 8000, 
        stock: 5,
    },
    {
        id: 2, 
        name: "Mouse", 
        price: 150, 
        stock: 0,
    },
    {
        id: 3, 
        name: "Keyboard", 
        price: 350, 
        stock: 8,
    },
    {
        id: 4, 
        name: "Screen", 
        price: 2200, 
        stock: 3,
    },
    {
        id: 5, 
        name: "Headphones", 
        price: 500, 
        stock: 0,
    },
    {
        id: 6, 
        name: "Phone", 
        price: 6000, 
        stock: 4,
    },
];

function analyzeproducts(products){
    let totalprices=0;
    let maxproduct=products[0];
    let minproduct=products[0];
    let totalproducts=products.length;
    let availableproducts=0;
    let anavailableproduct=0;
    let productakbr7000=0;

    for(let product of products){
        if(product.stock>0){
            availableproducts++;
        };
        if(product.stock===0){
            anavailableproduct++;
        };
        totalprices+=product.price;
        if(product.price>maxproduct.price){
            maxproduct=product;
        };
        if(product.price<minproduct.price){
            minproduct=product;
        };
        if(product.price>1000){
            productakbr7000++;
        };
    };
    return `\nTotal products :\t${totalproducts},\n
    Available products :\t${availableproducts},\n
    Out of stock :\t${anavailableproduct},\n
    Total prices :\t${totalprices} MAD,\n
    Most expensive :\t${maxproduct.name}, ${maxproduct.price} MAD,\n
    Cheapest :\t${minproduct.name}, ${minproduct.price} MAD,\n
    Products above 1000 :\t${productakbr7000}.`
    };
let result=analyzeproducts(products);
console.log(result);