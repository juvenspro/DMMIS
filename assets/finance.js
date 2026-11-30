(function(root){
const incoming=['income','rent','borrow','collect','capital_in'];
function cashEffect(t,id){const a=Number(t.amount);if(t.type==='transfer')return (Number(t.to_account_id)===Number(id)?a:0)-(Number(t.account_id)===Number(id)?a:0);return Number(t.account_id)===Number(id)?(incoming.includes(t.type)?a:-a):0;}
function balance(account,transactions){return Number(account.opening)+transactions.reduce((s,t)=>s+cashEffect(t,account.id),0);}
function totals(transactions){return transactions.reduce((r,t)=>{const a=Number(t.amount),i=Number(t.interest);if(['income','rent'].includes(t.type))r.income+=a;if(t.type==='collect')r.income+=i;if(t.type==='expense')r.expenses+=a;if(t.type==='repay')r.expenses+=i;if(t.type==='personal')r.personal+=a;return r;},{income:0,expenses:0,personal:0});}
function remaining(loan,transactions){let p=0,i=0;transactions.filter(t=>Number(t.loan_id)===Number(loan.id)&&['repay','collect'].includes(t.type)).forEach(t=>{p+=Number(t.principal);i+=Number(t.interest);});return {principal:Number(loan.principal)-p,interest:Number(loan.interest)-i,total:Number(loan.principal)+Number(loan.interest)-p-i};}
const api={cashEffect,balance,totals,remaining};root.Finance=api;if(typeof module!=='undefined')module.exports=api;
})(typeof window!=='undefined'?window:globalThis);
