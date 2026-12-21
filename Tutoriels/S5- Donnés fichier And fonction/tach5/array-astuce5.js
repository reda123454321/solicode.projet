let products = [
    "Laptop",
    "Mouse",
    "Keyboard",
    "Mouse",
    "Monitor",
    "Webcam",
    "Keyboard",
    "Mouse"
];
products.push("Headphones", "Printer");
for(let i=0; i<=products.length; i++){
    if(products[i]==="Mouse"){
        products.splice(i,1);
    };
}
console.log(products);
