<?PHP
// TO DO:
	// Title and content ands Tags - enforce requirement
	// whne enforcing requirement, make sure the data the user entered isn;t lost

require_once("../includes/text_filter.php"); 
require_once("../includes/global_functions.php"); 
require_once("../includes/db_commands.php"); 
require_once("../includes/constants.php"); 

session_start();
//session_regenerate_id(true);
db_connect('submission');

if(!empty($_SESSION['user_id']))
{
	$user_id = numbers_and_letters_only($_SESSION['user_id']); // Change
	$privilege = $_SESSION['status']; // Assigned by the system during accoutn creation, so no need to sanitize
	$username = numbers_and_letters_only($_SESSION['username']); // Change
	
	// prepare variables, set to null
	$title = '';
	$content = '';
	$type = '';
	$ip_address = '';
	$tags = '';
	
	// If the form submit button was hit	
	if (!empty($_POST['submit']))
	{
		$title 			= max_length($_POST['post_title'], MAX_LENGTH_TITLE); 
		$content 		= content_validation($_POST['post_content'], MAX_LENGTH_CONTENT);
		$tags 			= max_length($_POST['post_tags'], MAX_LENGTH_TAGS);
		
		// if all the required fields are not empty
		if (!empty($_POST['post_title']) && !empty($_POST['post_content']) && !empty($_POST['post_tags']))
		{
			$generated_id = random_char_generator(ID_LENGTH);
			$generated_id = chk_rand_duplicate (random_char_generator(ID_LENGTH), 
			"SELECT submission_id FROM writing_submissions WHERE submission_id='{$generated_id}'");
				
			date_default_timezone_set  (DEFAULT_TIME_ZONE);
			$date_created		= max_length(DEFAULT_TIME. TIME_ZONE_PREFIX, MAX_LENGTH_DATE);
			
			$type 				= max_length($_POST['post_type'], MAX_LENGTH_SUBMISSION_TYPE);
			$ip_address 		= max_length($_SERVER['REMOTE_ADDR'], MAX_LENGTH_IP);
			
			$ratings_enabled 	= (int) numbers_only($_POST['ratings_enabled']);
			$comments_enabled 	= (int) numbers_only($_POST['comments_enabled']);
			$visible 			= (int) numbers_only($_POST['visible']);
			$comment_rating_enabled =  (int) numbers_only($_POST['com_rate_en']);
			
			switch ($ratings_enabled)
			{
				case '0':
					$ratings_enabled = '0';
					break;
		
				case '1':
					$ratings_enabled = '1';
					break;		
				
				default:
					$ratings_enabled = '1';
					break;
				
			}
			switch ($comment_rating_enabled)
			{
				case '0':
					$comment_rating_enabled = '0';
					break;
		
				case '1':
					$comment_rating_enabled = '1';
					break;		
				
				default:
					$comment_rating_enabled = '1';
					break;
				
			}
			switch ($comments_enabled)
			{
				case '0':
					$comments_enabled = '0';
					break;
		
				case '1':
					$comments_enabled = '1';
					break;		
				
				default:
					$comments_enabled = '1';
					break;
				
			}
			switch ($visible)
			{
				case '0':
					$visible = '0';
					break;
		
				case '1':
					$visible = '1';
					break;		
				
				default:
					$visible = '1';
					break;
				
			}
			switch ($type)
			{
				case 'tutorial':
					$type = 'tutorial';
					break;
		
				case 'review':
					$type = 'review';
					break;	
					
				case 'stories':
					$type = 'stories';
					break;		
				
				default:
					$type = 'tutorial';
					break;
				
			}
	
			
			// assign variables
			db_query("Insert into writing_submissions (submission_id, 
			post_title, 
			post_content, 
			post_type, 
			anchor_links,
			user_id, 
			date_created,
			date_edited,  
			ip_address, 
			ratings_enabled, 
			comments_enabled,
			comment_rating_enabled,
			visible) 
			
			Values ('{$generated_id}',
			'{$title}', 
			'{$content}', 
			'{$type}', 
			'',
			'{$user_id}', 
			'{$date_created}',
			'{$date_created}',
			'{$ip_address}', 
			'{$ratings_enabled}', 
			'{$comments_enabled}', 
			'{$comment_rating_enabled}',
			'{$visible}')");
			
			db_query("Insert into writing_tags (submission_id, tags) Values ('{$generated_id}','{$tags}')");
			
			// This creates an entry in the image_flags table
			db_query("Insert into writing_flags (submission_id) Values ('{$generated_id}')");
			
			// This creates an entry in the votes table
			db_query("Insert into writing_votes (submission_id) Values ('{$generated_id}')");
		}
		else // The user left some field(s) empty
		{	
			echo 'Posting Failed. Please Re-Check the Following:<br/>';
			switch (empty($_POST['post_title']))
			{
				case 0:
					break;
				case 1:
					echo 'Title not set<br/>';
				default:
					break;
			}
			switch (empty($_POST['post_content']))
			{
				case 0:
					break;
				case 1:
					echo 'Content not set<br/>';
				default:
					break;
			}
			switch (empty($_POST['post_tags']))
			{
				case 0:
					break;
				case 1:
					echo 'Tags not set<br/>';
				default:
					break;
			}
		}
	}
}
else
{
	// Session ID is not set which means the user isn't authenticated
	redirect_to(DEFAULT_REDIRECT);

}

db_close();

html_head(SITE_TITLE); 
?>


<form name="form1" method="post" action="">
<table width="879">
  <tr>
    <td>Title</td>
    <td><input name="post_title" type="text" id="textfield5" size="90" value="<?PHP echo $title;?>"/></td>
  </tr>
  <tr>
    <td>Content</td>
    <td><textarea name="post_content" id="content" cols="90" rows="10"><?PHP echo $content;?></textarea></td>
  </tr>
  <tr>
    <td>Tags</td>
    <td><input name="post_tags" type="text" id="textfield4" size="90" value="<?PHP echo $tags;?>"/></td>
  </tr>
  <tr>
    <td>Post under:</td>
    <td><select name="post_type" id="post_category">
        <option value="tutorial">Tutorial</option>
        <option value="review">Review</option>
        <option value="stories">Fanfiction/Creative Writing</option>
    </select></td>
  </tr>
  <tr>
    <td>Ratings Enabled? </td>
    <td><input type="radio" name="ratings_enabled" id="radio9" value="1" CHECKED/>
      Yes
      <input type="radio" name="ratings_enabled" id="radio10" value="0" />
      No</td>
  </tr>
  <tr>
    <td>Comments Enabled?</td>
    <td><input type="radio" name="comments_enabled" id="radio5" value="1" CHECKED/>
      Yes
      <input type="radio" name="comments_enabled" id="radio6" value="0" />
      No</td>
  </tr>
    <tr>
      <td width="131">Comment Ratings Enabled?</td>
      <td width="736"><input type="radio" name="com_rate_en" id="radio3" value="1" checked="checked"/>Yes
  <input type="radio" name="com_rate_en" id="radio4" value="0" />No</td>
    </tr>
    <tr>
      <td>Visible ?</td>
      <td><input type="radio" name="visible" id="radio" value="1" checked="checked"/>
        Yes
        <input type="radio" name="visible" id="radio2" value="0" />
        No</td>
    </tr>
    <tr>
      <td width="131">&nbsp;</td>
      <td width="736">&nbsp;</td>
    </tr>          
    <tr>
      <td colspan="2"><input type="submit" name="submit" id="button" value="Submit"></td>
    </tr>
</table>
</form>

<?PHP html_foot(); ?>