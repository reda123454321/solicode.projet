let products = [
    {
        name: "Laptop", 
        price: 8000
    },
    { 
        name: "Mouse", 
        price: 150,
    },
    {
         name: "Keyboard", 
         price: 350,
    },
    {
         name: "Monitor", 
         price: 2200,
    },
    {
         name: "Webcam", 
         price: 450,
    },
    {
         name: "Headphones", 
         price: 600,
    }
];
let expensiveProducts=products.filter(function(product){
    return product.price>500});
    console.log(expensiveProducts);
    console.log(products)
