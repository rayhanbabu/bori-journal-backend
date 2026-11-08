<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>

*{
  box-sizing: border-box;
   color:#0748eb;
}

  .border{
   border: 5px double #0748eb;
  }
  
  .vl{
       border-left: 5px double #0748eb;
       height: 630px;
      }   
  
  .boldheader{
	border:3px double red;
  }
.row::after {
  content: "";
  clear: both;
  display: table; 
}

[class*="col-"] {
  float: left;
  padding: 10px;
}

.col-1 {width: 8.33%;}
.col-2 {width: 16.66%;}
.col-3 {width: 25%;}
.col-4 {width: 33.33%;}
.col-5 {width: 41.66%;}
.col-6 {width: 50%;}
.col-7 {width: 58.33%;}
.col-8 {width: 66.66%;}
.col-9 {width: 75%;}
.col-10 {width: 83.33%;}
.col-11 {width: 91.66%;}
.col-12 {width: 100%;}
.col-13 {width: 1.00%;}

  html{
      font-family: "Lucida Sans", sans-serif;
   }

     #school{
		   font-size:16px;
		   text-align:center;  
		 
	   }

     #up{
		 font-size:20px;
		 text-align:center;
         
	   }

     #school1{    
		    font-size:24px;
        font-weight: bold;
		    text-align:center;
		    margin-right:-110px;
           
	   }

     #up1{
		  font-size:18px;
      font-weight: bold;
		  text-align:center;
		  margin-right:-110px;
	   }

     #header{
		   font-size:22px;
      
		   text-align:center;
	  }

      #text{
	      padding:5px;
		  font-size:16px;
	   }	 
     
     .rayhan {
     position: absolute;
     left:465px;
    top:150px;
    z-index: -1;
     opacity: .2;
  }

   .headerlogo{
    	position: absolute;
       left:320px;
       top:40px;
      z-index: -1;
      opacity: .9;
   }

.page-break{
          page-break-after:always;
       }

</style>
</head>
<body>

<div class="rayhan">
   @if(!empty($school->user->profile_picture) && file_exists(public_path('/uploads/admin/'.$school->user->profile_picture)))
    <img src="{{ public_path('/uploads/admin/'.$school->user->profile_picture) }}" style="width:400px; height:400px;"/>
    @endif
  </div>
  
  <div class="headerlogo">
    @if(!empty($school->user->profile_picture) && file_exists(public_path('/uploads/admin/'.$school->user->profile_picture)))
    <img src="{{ public_path('/uploads/admin/'.$school->user->profile_picture) }}" style="width:100px; height:100px;"/>
    @endif
  </div>

  <div class="border">
  <div class="row">
    <div class="col-3">
         <p id="school"> {{ strtoupper($school->english_name) }} </p>
		   <p id="up">{{ strtoupper($school->full_address) }}</p>
		 
		       <p id="header"> <b class="boldheader">TESTIMONIAL</b></p>
	    
           <p id="text">Name <b> {{strtoupper($testimonial?->name)}} </b>,Father's Name <b> {{strtoupper($testimonial?->father_name)}} </b> 
		      Mother's Name <b> {{strtoupper($testimonial?->mother_name)}} </b>  , <b> {{strtoupper($testimonial?->address)}} </b>
			   Group <b> {{strtoupper($testimonial?->group_name)}} </b> , G.P.A Point <b> {{strtoupper($testimonial?->gpa)}} </b>, Roll No 
			  <b> {{strtoupper($testimonial?->roll)}} </b>, Registration No <b>  {{strtoupper($testimonial?->registration)}} 

        </b>, Session <b> {{strtoupper($testimonial?->session_name)}} </b>
              .His/Her date of birth  <b><?php echo date('d-F-Y',strtotime($testimonial?->date_of_birth)) ?></b>.
		   </p>
		   <br><br>
		    <p align="right"> Head teacher Signature</p>
     
	 </div>
	
	  <div class="col-13">
	     <div class="vl"></div>
	 </div>
  
       <div class="col-8">
           <p id="school1"> {{strtoupper($school->english_name)}}</p> 
		   <p id="up1"> {{ strtoupper($school->full_address) }}</p>
		 
		     <p id="header"> <b class="boldheader">TESTIMONIAL</b></p>
			 
	
      <p id="text"> Certified that <b>  {{strtoupper($testimonial?->name)}} </b>, Father's Name:<b> {{strtoupper($testimonial?->father_name)}} </b>, 
	  Mother's Name:<b> {{strtoupper($testimonial?->mother_name)}} </b>,<b> {{strtoupper($testimonial?->address)}} </b>
	  was a student of this Institution.He/She appeared at secondary and higher secondary education 
	  board,<b> {{strtoupper($testimonial?->board_name)}} </b> from group <b> {{strtoupper($testimonial?->group_name)}} </b> hold in the year <b> {{strtoupper($testimonial?->year)}} </b>
	  and obtained G.P.A Point <b> {{strtoupper($testimonial?->gpa)}} </b> and  grade <b> {{strtoupper($testimonial?->grade)}}  </b>.His/Her Roll No 
	  <b> {{strtoupper($testimonial?->roll)}} </b>, Registration No <b>  {{strtoupper($testimonial?->registration)}} </b> of the session  <b> {{strtoupper($testimonial?->session_name)}} </b> and
	  date of birth <?php echo date('d-F-Y',strtotime($testimonial?->date_of_birth)) ?>.In Word <b> <?php  echo strtoupper(convertNumber(date('j',strtotime($testimonial?->date_of_birth)))) ?>
	  <?php  echo strtoupper(date('F',strtotime($testimonial?->date_of_birth))) ?> <?php echo strtoupper(convertNumber(date('Y',strtotime($testimonial?->date_of_birth)))) ?> </b>
		   </p>

		   <p id="text">
		      During his/her studies in this Institution his/her did not take part in activities
			    subversive of the state of discipline. <br><br>

			    I wish his/her every success in life.
		   </p>
		   
		   
		    <br><br>
		   <p align="right"> Head teacher Signature </p>
     </div>
   </div>
	</div>
 
  






</body>
</html>


