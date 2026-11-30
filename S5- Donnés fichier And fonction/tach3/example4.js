let orders = [
    {
        id: 1, 
        customer: "Ahmed", 
        total: 2500, 
        status: "completed",
    },
    {
        id: 2, 
        customer: "Sara", 
        total: 1200, 
        status: "pending",
    },
    {
        id: 3, 
        customer: "Youssef", 
        total: 4500, 
        status: "completed",
    },
    {
        id: 4, 
        customer: "Meryem", 
        total: 800, 
        status: "cancelled",
    },
    {
        id: 5, 
        customer: "Omar", 
        total: 3200, 
        status: "completed",
    },
    {
        id: 6, 
        customer: "Salma", 
        total: 1800, 
        status: "pending",
    },
    {
        id: 7, 
        customer: "Hamza", 
        total: 6000, 
        status: "completed",
    },
    {
        id: 8, 
        customer: "Imane", 
        total: 950, 
        status: "cancelled",
    },
];

function analyzeorder(orders){
    let total_orders=orders.length;
    let completed_orders=0;
    let pending_orders=0;
    let cancelled_orders=0;
    let total_revenue=0;
    let most_expencive=orders[0];
    let cheapest_order=orders[0];
    let orders_above=0;

    for(let order of orders){
        if(order.status==="completed"){
            completed_orders++;
            total_revenue=order.total+total_revenue;
        };
        if(order.status==="pending"){
            pending_orders++;
        };
        if(order.status==="cancelled"){
            cancelled_orders++;
        };
        if(order.total>most_expencive.total){
            most_expencive=order
        };
        if(order.total<cheapest_order.total){
            cheapest_order=order;
        };
        if(order.total>2000){
            orders_above++;
        };
    };
    return `\n Total_orders :\t${total_orders},\n
    Completed orders :\t${completed_orders},\n
    Pending orders :\t${pending_orders},\n
    Cancelled orders :\t${cancelled_orders},\n
    Total revenue :\t${total_revenue},\n
    Most expencive :\t${most_expencive.customer}, ${most_expencive.total} MAD,\n
    Cheapest order :\t${cheapest_order.customer}, ${cheapest_order.total} MAD,\n
    Orders above 2000 MAD :\t${orders_above}`;
};
let result= analyzeorder(orders);
console.log(result);