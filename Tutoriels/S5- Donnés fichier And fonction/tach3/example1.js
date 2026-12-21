console.log("==================EXAMPLE1====================");

function getdiscount(price){
    let discount=0;
    let price_total=0;
    switch(true){
        case price>1000:
            discount=price*0.20;
            price_total=price-discount;
            return `discount : ${discount}, price : ${price_total}`;
        case price>=500:
            discount=price*0.10;
            price_total=price-discount;
            return `discount : ${discount}, price : ${price_total}`;
        case price<500:
            price_total=price;
            discount=0;
            return `discount : ${discount}, price : ${price_total}`;
        default:
            return "Something wrong";
    }
}
let result=getdiscount(1200);
console.log(result);

console.log("================EXAMPLE2=================");

function getgrade(note){
    if(note<=20 && note>=0){
        switch(true){
        case note>=17:
            return "Exellent";
        case note>=14:
            return "Very good";
        case note>=12:
            return "Good";
        case note>=10:
            return "Passed";
        default:
            return "Failed";
    }
    }
    else{
        return "something wrong";
    }
}
let result2=getgrade(17);
console.log(result2);

console.log("==============EXAMPLE3=============");

function getorder(price, quantity, member){
    
    if(quantity>0 && price>0){
        let total_price=price*quantity;
        let price_discount=null;
        let discount=null;
        switch(true){
            case member==="gold":
                discount=total_price*0.20;
                price_discount=total_price-discount;
                return `Original price :${total_price}\n Quantity :${quantity}\n Discount :${discount}\n Total Price :${price_discount}`;
            case member==="silver":
                discount=total_price*0.10;
                price_discount=total_price-discount;
                return `Original price :${total_price}\n Quantity :${quantity}\n Discount :${discount}\n Total Price :${price_discount}`;
            case member==="bronze":
                discount=total_price*0.05;
                price_discount=total_price-discount;
                return `Original price :${total_price}\n Quantity :${quantity}\n Discount :${discount}\n Total Price :${price_discount}`;
            default:
                discount=0;
                price_discount=total_price-discount;
                return `Original price :${total_price}\n Quantity :${quantity}\n Discount :${discount}\n Total Price :${price_discount}`;
        }
    }
    return "Wrong data";
}
let result3=getorder(1500, 5, "gold");
console.log(result3);

console.log("===============EXAMPLE4==============");

function getmin(numbers){
    let min=numbers[0];
    for (let number of numbers){
        if(number<min){
            min=number;
        };
    }
    return min
};
let result4=getmin([0,1,2,3,4,5]);
console.log(result4);

console.log("================EXAMPLE5===============");

function countnegative(numbers){
    let count=0;
    for(let number of numbers){
        if(number<0){
            count++;
        }
    }
    return count
}
let result5=countnegative([5, -6, 3, 9, 0, -200, -62]);
console.log(result5);

console.log("============EXAMPLE6===============");
function calculateaverage(numbers){
    let counter=0;
    for(let number of numbers){
        counter=(counter+number);
    }
    return counter/numbers.length;
}
let result6=calculateaverage([5,5,5,5]);
console.log(result6);

console.log("================EXAMPLE7=============");
function getmax(numbers){
   let max=numbers[0];
    for(let number of numbers){
        if(number > max){
            max=number;
        }
    }
    return max;
}
let result7=getmax([10, 7, 20, 20, 400, 1000]);
console.log(result7);

console.log("===============EXAMPLE8===============");
function sumpositive(numbers){
    let counter=0;
    for(let number of numbers){
        if(number>0){
            counter+=number;
        }
    }
    return counter
}
let result8=sumpositive([-6, 10, -6, 10, -10, 10, -10, 10,]);
console.log(result8);

console.log("==============EXAMPLE9===============");
function counteven(numbers){
    let counter=0;
    for(let number of numbers){
        if(number%2===0){
            counter++;
        };
    };
    return counter;
}
let result9=counteven([10, 10, 10, 15, -2, -1, 610, -20]);
console.log(result9);