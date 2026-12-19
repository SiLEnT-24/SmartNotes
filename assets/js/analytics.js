(function(){const el=document.getElementById('chartData');if(!el||!window.Chart)return;const d=JSON.parse(el.textContent);
const txt=getComputedStyle(document.body).color;Chart.defaults.color=txt;
new Chart(c1,{type:'line',data:{labels:d.days,datasets:[{label:'Downloads',data:d.dl,borderColor:'#60A5FA',backgroundColor:'rgba(96,165,250,.2)',fill:true,tension:.3}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
new Chart(c2,{type:'bar',data:{labels:d.subjects,datasets:[{label:'Notes',data:d.counts,backgroundColor:'#8B5CF6'}]},options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
new Chart(c3,{type:'doughnut',data:{labels:['Pending','Approved','Rejected'],datasets:[{data:d.status,backgroundColor:['#F59E0B','#22C55E','#EF4444']}]}});})();
